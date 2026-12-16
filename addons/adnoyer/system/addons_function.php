<?php
if (!function_exists('adnoyerEnsureSchema')) {
    function adnoyerEnsureSchema(){
        global $mysqli;
        $queries = array(
            "CREATE TABLE IF NOT EXISTS `boom_adnoyer_rewards` (
                `adnoyer_id` INT(10) NOT NULL,
                `reward_enabled` TINYINT(1) NOT NULL DEFAULT 0,
                `reward_gold` INT(10) UNSIGNED NOT NULL DEFAULT 0,
                `notification_text` VARCHAR(1000) NOT NULL DEFAULT '',
                PRIMARY KEY (`adnoyer_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
            "CREATE TABLE IF NOT EXISTS `boom_adnoyer_reward_links` (
                `link_id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                `token` CHAR(64) NOT NULL,
                `adnoyer_id` INT(10) NOT NULL,
                `target_url` VARCHAR(2048) NOT NULL,
                `reward_gold` INT(10) UNSIGNED NOT NULL DEFAULT 0,
                `notification_text` VARCHAR(1000) NOT NULL DEFAULT '',
                `created_at` INT(10) UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`link_id`),
                UNIQUE KEY `token` (`token`),
                KEY `created_at` (`created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
            "CREATE TABLE IF NOT EXISTS `boom_adnoyer_reward_claims` (
                `claim_id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                `link_id` BIGINT(20) UNSIGNED NOT NULL,
                `user_id` INT(10) UNSIGNED NOT NULL,
                `claimed_at` INT(10) UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`claim_id`),
                UNIQUE KEY `one_claim_per_link_user` (`link_id`,`user_id`),
                KEY `claimed_at` (`claimed_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
        );
        foreach($queries as $sql){
            if(!$mysqli->query($sql)) return false;
        }
        $table = $mysqli->query("SHOW TABLES LIKE 'boom_adnoyer'");
        if($table && $table->num_rows > 0){
            $column = $mysqli->query("SHOW COLUMNS FROM `boom_adnoyer` LIKE 'adnoyer_content'");
            if($column && $column->num_rows > 0){
                $col = $column->fetch_assoc();
                if(stripos((string)$col['Type'], 'text') !== 0){
                    if(!$mysqli->query("ALTER TABLE `boom_adnoyer` MODIFY `adnoyer_content` TEXT NOT NULL")) return false;
                }
            }
        }
        return true;
    }
}

if (!function_exists('adnoyerValidUrl')) {
    function adnoyerValidUrl($url){
        $url = trim(html_entity_decode((string)$url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if($url === '' || strlen($url) > 1900) return false;
        $parts = @parse_url($url);
        if(!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) return false;
        $scheme = strtolower($parts['scheme']);
        if(!in_array($scheme, array('http','https'), true)) return false;
        if(preg_match('/[\x00-\x20]/', $url) || strpos($url, chr(92)) !== false) return false;
        return $url;
    }
}

if (!function_exists('adnoyerCleanNode')) {
    function adnoyerCleanNode($node, $dom){
        $allowed = array('a','p','h1','h2','h3','h4','ul','li','b','strong','br','i','span','u','strike','small','del','hr','sub','ol','blockquote','center','font');
        if($node->nodeType === XML_TEXT_NODE){
            return htmlspecialchars($node->nodeValue, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }
        if($node->nodeType !== XML_ELEMENT_NODE) return '';
        $tag = strtolower($node->nodeName);
        if(in_array($tag, array('script','style','iframe','object','embed','svg','math','form','input','button','textarea','video','audio','source','img','link','meta'), true)) return '';
        $inner = '';
        foreach($node->childNodes as $child){ $inner .= adnoyerCleanNode($child, $dom); }
        if(!in_array($tag, $allowed, true)) return $inner;
        if($tag === 'a'){
            $url = adnoyerValidUrl($node->getAttribute('href'));
            if(!$url) return $inner;
            return '<a href="'.htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'" target="_blank" rel="noopener noreferrer nofollow">'.$inner.'</a>';
        }
        if(in_array($tag, array('br','hr'), true)) return '<'.$tag.' />';
        return '<'.$tag.'>'.$inner.'</'.$tag.'>';
    }
}

if (!function_exists('adnoyerEscape')) {
    function adnoyerEscape($html){
        $html = (string)$html;
        if(strlen($html) > 20000) $html = substr($html, 0, 20000);
        // Remove dangerous elements with their contents before parsing.
        $html = preg_replace('~<(script|style|iframe|object|embed|svg|math|form|textarea|video|audio)\\b[^>]*>.*?</\\1\\s*>~is', '', $html);
        if(class_exists('DOMDocument')){
            $prev = libxml_use_internal_errors(true);
            $dom = new DOMDocument('1.0', 'UTF-8');
            $wrapped = '<?xml encoding="UTF-8"><!DOCTYPE html><html><body><div id="adnoyer-root">'.$html.'</div></body></html>';
            $loaded = $dom->loadHTML($wrapped, LIBXML_NONET | LIBXML_COMPACT);
            $root = $loaded ? $dom->getElementById('adnoyer-root') : false;
            $safe = '';
            if($root){ foreach($root->childNodes as $child){ $safe .= adnoyerCleanNode($child, $dom); } }
            libxml_clear_errors();
            libxml_use_internal_errors($prev);
            if($root) return $safe;
        }
        // Conservative fallback: retain only simple formatting and validated HTTP(S) anchors.
        $html = strip_tags($html, '<a><p><h1><h2><h3><h4><ul><li><b><strong><br><i><span><u><strike><small><del><hr><sub><ol><blockquote><center><font>');
        $invalidAnchorDepth = 0;
        $html = preg_replace_callback('~</?([a-z0-9]+)\\b([^>]*)>~i', function($m) use (&$invalidAnchorDepth){
            $tag = strtolower($m[1]);
            $closing = (isset($m[0][1]) && $m[0][1] === '/');
            $allowed = array('a','p','h1','h2','h3','h4','ul','li','b','strong','br','i','span','u','strike','small','del','hr','sub','ol','blockquote','center','font');
            if(!in_array($tag, $allowed, true)) return '';
            if($closing){
                if($tag === 'a' && $invalidAnchorDepth > 0){ $invalidAnchorDepth--; return '</span>'; }
                return '</'.$tag.'>';
            }
            if($tag === 'a'){
                if(preg_match("~\\bhref\\s*=\\s*(?:\"([^\"]*)\"|\'([^\']*)\'|([^\\s>]+))~i", $m[2], $hm)){
                    $candidate = $hm[1] !== '' ? $hm[1] : ($hm[2] !== '' ? $hm[2] : ($hm[3] ?? ''));
                    $url = adnoyerValidUrl($candidate);
                    if($url) return '<a href="'.htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'" target="_blank" rel="noopener noreferrer nofollow">';
                }
                $invalidAnchorDepth++;
                return '<span>';
            }
            if(in_array($tag, array('br','hr'), true)) return '<'.$tag.' />';
            return '<'.$tag.'>';
        }, $html);
        return $html;
    }
}

if (!function_exists('adnoyerPrepareRewardLinks')) {
    function adnoyerPrepareRewardLinks($content, $adnoyerId, $enabled, $gold, $notify){
        global $mysqli;
        if((int)$enabled !== 1 || (int)$gold < 1) return $content;
        return preg_replace_callback('~<a\\s+href="([^"]+)"[^>]*>(.*?)</a>~is', function($m) use ($mysqli, $adnoyerId, $gold, $notify){
            $url = adnoyerValidUrl($m[1]);
            if(!$url) return $m[0];
            try { $token = bin2hex(random_bytes(32)); }
            catch(Exception $e){ $token = hash('sha256', uniqid('', true).mt_rand()); }
            $created = time();
            $stmt = $mysqli->prepare("INSERT INTO boom_adnoyer_reward_links (token,adnoyer_id,target_url,reward_gold,notification_text,created_at) VALUES (?,?,?,?,?,?)");
            if(!$stmt) return $m[0];
            $id = (int)$adnoyerId; $amount = (int)$gold; $message = (string)$notify;
            $stmt->bind_param('sisisi', $token, $id, $url, $amount, $message, $created);
            $ok = $stmt->execute(); $stmt->close();
            if(!$ok) return $m[0];
            return '<a href="addons/adnoyer/system/reward.php?t='.$token.'" target="_blank" rel="noopener noreferrer nofollow">'.$m[2].'</a>';
        }, $content);
    }
}
?>
