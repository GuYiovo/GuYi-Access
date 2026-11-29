<?php
/**
 * 后台「更新日志」数据源
 * ------------------------------------------------------------------
 * 直接读取官网 https://guyi-access-wed.pages.dev/changelog/ 的索引与正文，
 * 不在本地重写内容；结果缓存到临时目录，避免每次打开后台都打远端。
 */
if (!class_exists('Changelog')) {

class Changelog
{
    const BASE_URL  = 'https://guyi-access-wed.pages.dev/changelog/';
    const CACHE_TTL = 1800; // 30 分钟

    public static function cacheFile()
    {
        return sys_get_temp_dir() . '/guyi_changelog_' . md5(self::BASE_URL) . '.json';
    }

    /**
     * @return array{ok:bool,error?:string,items?:array}
     */
    public static function load($force = false)
    {
        $cache = self::cacheFile();
        if (!$force && is_file($cache)) {
            $raw = @file_get_contents($cache);
            $data = $raw ? json_decode($raw, true) : null;
            if (is_array($data) && isset($data['time']) && time() - intval($data['time']) < self::CACHE_TTL) {
                return ['ok' => true, 'items' => $data['items'] ?? [], 'fetched_at' => intval($data['time']), 'cached' => true];
            }
        }

        $indexRaw = self::httpGet(self::BASE_URL . 'index.json');
        if ($indexRaw === false) {
            return self::staleOrError($cache, '无法连接到官网更新日志');
        }
        $index = json_decode($indexRaw, true);
        if (!is_array($index) || empty($index['entries']) || !is_array($index['entries'])) {
            return self::staleOrError($cache, '官网更新日志索引格式异常');
        }

        $items = [];
        foreach (array_slice($index['entries'], 0, 20) as $entry) {
            $date = (string)($entry['date'] ?? '');
            $file = (string)($entry['file'] ?? '');
            // 只接受官网约定格式，避免被当成任意 URL 抓取
            if (!preg_match('/^\d{4}\.\d{2}\.\d{2}$/', $date)) continue;
            if (!preg_match('/^\d{4}\.\d{2}\.\d{2}\.md$/', $file)) continue;

            $md = self::httpGet(self::BASE_URL . $file);
            $items[] = [
                'date'    => $date,
                'title'   => (string)($entry['title'] ?? ''),
                'summary' => (string)($entry['summary'] ?? ''),
                'html'    => $md === false ? '<p>正文读取失败，请稍后刷新。</p>' : self::markdown($md),
            ];
        }

        if (!$items) {
            return self::staleOrError($cache, '官网暂无可读取的更新记录');
        }

        @file_put_contents($cache, json_encode(['time' => time(), 'items' => $items], JSON_UNESCAPED_UNICODE), LOCK_EX);
        return ['ok' => true, 'items' => $items, 'fetched_at' => time(), 'cached' => false];
    }

    private static function staleOrError($cache, $error)
    {
        if (is_file($cache)) {
            $data = json_decode((string)@file_get_contents($cache), true);
            if (is_array($data) && !empty($data['items'])) {
                return ['ok' => true, 'items' => $data['items'], 'stale' => true, 'error' => $error, 'fetched_at' => intval($data['time'] ?? 0)];
            }
        }
        return ['ok' => false, 'error' => $error];
    }

    private static function httpGet($url)
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_CONNECTTIMEOUT => 4,
                CURLOPT_TIMEOUT        => 8,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_USERAGENT      => 'GuYiAccess-Admin/2026.11.29',
            ]);
            $body = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            return ($body !== false && $code >= 200 && $code < 300) ? $body : false;
        }

        $ctx = stream_context_create([
            'http' => ['timeout' => 8, 'user_agent' => 'GuYiAccess-Admin/2026.11.29'],
            'ssl'  => ['verify_peer' => true, 'verify_peer_name' => true],
        ]);
        $body = @file_get_contents($url, false, $ctx);
        return $body === false ? false : $body;
    }

    /** 极简 Markdown → HTML（标题/列表/代码块/引用/分隔线/粗体/行内代码/链接） */
    public static function markdown($md)
    {
        $lines = preg_split("/\r\n|\n|\r/", (string)$md);
        $out = [];
        $inCode = false;
        $listType = null;
        $para = [];

        $inline = function ($text) {
            $t = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
            $codes = [];
            $t = preg_replace_callback('/`([^`]+)`/', function ($m) use (&$codes) {
                $key = "@@C" . count($codes) . "@@";
                $codes[$key] = '<code>' . $m[1] . '</code>';
                return $key;
            }, $t);
            $t = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $t);
            $t = preg_replace('/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/', '<a href="$2" target="_blank" rel="noopener noreferrer">$1</a>', $t);
            if ($codes) $t = strtr($t, $codes);
            return $t;
        };

        $closeList = function () use (&$listType, &$out) {
            if ($listType) { $out[] = $listType === 'ul' ? '</ul>' : '</ol>'; $listType = null; }
        };
        $flushPara = function () use (&$para, &$out, $inline) {
            if ($para) { $out[] = '<p>' . $inline(implode(' ', $para)) . '</p>'; $para = []; }
        };

        foreach ($lines as $line) {
            if (preg_match('/^\s*```/', $line)) {
                $flushPara(); $closeList();
                $out[] = $inCode ? '</code></pre>' : '<pre><code>';
                $inCode = !$inCode;
                continue;
            }
            if ($inCode) { $out[] = htmlspecialchars($line, ENT_QUOTES, 'UTF-8'); continue; }

            if (!trim($line)) { $flushPara(); $closeList(); continue; }
            if (preg_match('/^\s*---+\s*$/', $line)) { $flushPara(); $closeList(); $out[] = '<hr>'; continue; }
            if (preg_match('/^\s*>\s?(.*)$/', $line, $m)) { $flushPara(); $closeList(); $out[] = '<blockquote>' . $inline($m[1]) . '</blockquote>'; continue; }

            if (preg_match('/^\s*(#{1,4})\s+(.+)$/', $line, $m)) {
                $flushPara(); $closeList();
                $lv = min(4, strlen($m[1]));
                $out[] = "<h{$lv}>" . $inline($m[2]) . "</h{$lv}>";
                continue;
            }
            if (preg_match('/^\s*[-*]\s+(.+)$/', $line, $m)) {
                $flushPara();
                if ($listType !== 'ul') { $closeList(); $out[] = '<ul>'; $listType = 'ul'; }
                $out[] = '<li>' . $inline($m[1]) . '</li>';
                continue;
            }
            if (preg_match('/^\s*\d+\.\s+(.+)$/', $line, $m)) {
                $flushPara();
                if ($listType !== 'ol') { $closeList(); $out[] = '<ol>'; $listType = 'ol'; }
                $out[] = '<li>' . $inline($m[1]) . '</li>';
                continue;
            }

            $para[] = trim($line);
        }

        $flushPara();
        $closeList();
        if ($inCode) $out[] = '</code></pre>';
        return implode("\n", $out);
    }
}

}
