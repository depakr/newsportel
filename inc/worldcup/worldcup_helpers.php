<?php
/**
 * FIFA World Cup 2026 helpers (worldcup26.ir API).
 */

if (!defined('WC_API_BASE')) {
    define('WC_API_BASE', 'https://worldcup26.ir/get/');
}

if (!function_exists('wc_cache_dir')) {
    function wc_cache_dir() {
        $dir = defined('APP_ROOT') ? APP_ROOT . DIRECTORY_SEPARATOR . 'cache' : dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'cache';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir;
    }
}

if (!function_exists('wc_fetch_remote_json')) {
    function wc_fetch_remote_json($endpoint, $timeout = 3) {
        $url = WC_API_BASE . ltrim($endpoint, '/');
        $timeout = max(1, min(20, (int) $timeout));
        if (!function_exists('curl_init')) {
            $ctx = stream_context_create(array(
                'http' => array('timeout' => $timeout, 'header' => "Accept: application/json\r\n"),
                'ssl' => array('verify_peer' => true, 'verify_peer_name' => true),
            ));
            $raw = @file_get_contents($url, false, $ctx);
        } else {
            $ch = curl_init($url);
            curl_setopt_array($ch, array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_CONNECTTIMEOUT => 2,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTPHEADER => array('Accept: application/json'),
            ));
            $raw = curl_exec($ch);
            curl_close($ch);
        }
        if ($raw === false || $raw === '') {
            return null;
        }
        $data = @json_decode($raw, true);
        return is_array($data) ? $data : null;
    }
}

if (!function_exists('wc_read_cache_file')) {
    function wc_read_cache_file($cache_file) {
        if (!is_file($cache_file)) {
            return null;
        }
        $cached = @file_get_contents($cache_file);
        if ($cached === false) {
            return null;
        }
        $data = @json_decode($cached, true);
        return is_array($data) ? $data : null;
    }
}

if (!function_exists('wc_fetch_cached')) {
    /**
     * @param int $ttl Fresh window (seconds)
     * @param bool $blockRemote If false, never wait on network when any cache exists
     */
    function wc_fetch_cached($endpoint, $ttl = 60, $blockRemote = true) {
        $cache_file = wc_cache_dir() . DIRECTORY_SEPARATOR . 'wc_' . preg_replace('/[^a-z0-9_\-]/i', '_', $endpoint) . '.json';
        $age = is_file($cache_file) ? (time() - filemtime($cache_file)) : PHP_INT_MAX;
        $fresh = $age < $ttl;
        if ($fresh) {
            $data = wc_read_cache_file($cache_file);
            if (is_array($data)) {
                return $data;
            }
        }
        $stale = wc_read_cache_file($cache_file);
        // Homepage path: serve stale immediately (AJAX/page refresh can update later).
        if (!$blockRemote && is_array($stale)) {
            return $stale;
        }
        $data = wc_fetch_remote_json($endpoint, $blockRemote ? 3 : 2);
        if (is_array($data)) {
            @file_put_contents($cache_file, json_encode($data), LOCK_EX);
            return $data;
        }
        return is_array($stale) ? $stale : null;
    }
}

if (!function_exists('wc_team_names_np')) {
    function wc_team_names_np() {
        return array(
            'Mexico' => 'मेक्सिको',
            'South Africa' => 'दक्षिण अफ्रिका',
            'South Korea' => 'दक्षिण कोरिया',
            'Czech Republic' => 'चेक गणतन्त्र',
            'Canada' => 'क्यानाडा',
            'Bosnia and Herzegovina' => 'बोस्निया',
            'Qatar' => 'कतार',
            'Switzerland' => 'स्विजरल्याण्ड',
            'Brazil' => 'ब्राजिल',
            'Morocco' => 'मोरोक्को',
            'Scotland' => 'स्कटल्याण्ड',
            'Haiti' => 'हाइटी',
            'United States' => 'अमेरिका',
            'Paraguay' => 'पाराग्वे',
            'Australia' => 'अस्ट्रेलिया',
            'Turkey' => 'टर्की',
            'Germany' => 'जर्मनी',
            'Ivory Coast' => 'आइभोरी कोस्ट',
            'Curaçao' => 'कुरासाओ',
            'Ecuador' => 'इक्वेडर',
            'Netherlands' => 'नेदरल्याण्ड्स',
            'Japan' => 'जापान',
            'Sweden' => 'स्विडेन',
            'Tunisia' => 'ट्युनिसिया',
            'Belgium' => 'बेल्जियम',
            'Egypt' => 'इजिप्ट',
            'Iran' => 'इरान',
            'New Zealand' => 'न्युजिल्याण्ड',
            'Spain' => 'स्पेन',
            'Cape Verde' => 'केप भर्डे',
            'Saudi Arabia' => 'साउदी अरेबिया',
            'Uruguay' => 'उरुग्वे',
            'France' => 'फ्रान्स',
            'Senegal' => 'सेनेगल',
            'Norway' => 'नर्वे',
            'Iraq' => 'इराक',
            'Argentina' => 'अर्जेन्टिना',
            'Algeria' => 'अल्जेरिया',
            'Austria' => 'अस्ट्रिया',
            'Jordan' => 'जोर्डन',
            'Portugal' => 'पोर्चुगल',
            'Democratic Republic of the Congo' => 'कंगो',
            'Uzbekistan' => 'उज्बेकिस्तान',
            'Colombia' => 'कोलम्बिया',
            'England' => 'इङ्ल्याण्ड',
            'Croatia' => 'क्रोएसिया',
            'Ghana' => 'घाना',
            'Panama' => 'पानामा',
        );
    }
}

if (!function_exists('wc_team_label')) {
    function wc_team_label($nameEn, $short = '') {
        $nameEn = trim((string) $nameEn);
        $map = wc_team_names_np();
        if (isset($map[$nameEn])) {
            return $map[$nameEn];
        }
        if ($short !== '') {
            return $short;
        }
        return $nameEn;
    }
}

if (!function_exists('wc_stage_label_np')) {
    function wc_stage_label_np($type) {
        $type = strtolower(trim((string) $type));
        $map = array(
            'group' => 'समूह चरण',
            'r32' => '३२ को शीर्ष ३२',
            'round of 32' => '३२ को शीर्ष ३२',
            'r16' => 'शीर्ष १६',
            'round of 16' => 'शीर्ष १६',
            'qf' => 'क्वार्टर फाइनल',
            'quarter' => 'क्वार्टर फाइनल',
            'sf' => 'सेमी फाइनल',
            'semi' => 'सेमी फाइनल',
            'final' => 'फाइनल',
            'third' => 'तेस्रो स्थान',
        );
        foreach ($map as $key => $label) {
            if ($type === $key || strpos($type, $key) !== false) {
                return $label;
            }
        }
        return $type !== '' ? $type : 'खेल';
    }
}

if (!function_exists('wc_status_label_np')) {
    function wc_status_label_np($game) {
        if (!empty($game['finished'])) {
            return 'समाप्त';
        }
        if (!empty($game['is_live'])) {
            return 'प्रत्यक्ष';
        }
        return 'आगामी';
    }
}

if (!function_exists('wc_parse_bool')) {
    function wc_parse_bool($val) {
        if (is_bool($val)) {
            return $val;
        }
        $s = strtolower(trim((string) $val));
        return in_array($s, array('1', 'true', 'yes', 'finished'), true);
    }
}

if (!function_exists('wc_game_field')) {
    function wc_game_field($game, $keys, $default = '') {
        foreach ((array) $keys as $k) {
            if (isset($game[$k]) && $game[$k] !== '' && $game[$k] !== null) {
                return $game[$k];
            }
        }
        return $default;
    }
}

if (!function_exists('wc_build_teams_index')) {
    function wc_build_teams_index($teamsPayload) {
        $index = array();
        $list = array();
        if (isset($teamsPayload['teams']) && is_array($teamsPayload['teams'])) {
            $list = $teamsPayload['teams'];
        } elseif (is_array($teamsPayload) && isset($teamsPayload[0])) {
            $list = $teamsPayload;
        }
        foreach ($list as $team) {
            if (!is_array($team)) {
                continue;
            }
            $name = wc_game_field($team, array('name_en', 'name'));
            if ($name === '') {
                continue;
            }
            $index[$name] = array(
                'name_en' => $name,
                'name_np' => wc_team_label($name, wc_game_field($team, array('fifa_code', 'iso2'))),
                'flag' => wc_game_field($team, array('flag')),
                'group' => wc_game_field($team, array('groups', 'group')),
                'fifa_code' => wc_game_field($team, array('fifa_code', 'iso2')),
            );
        }
        return $index;
    }
}

if (!function_exists('wc_normalize_game')) {
    function wc_normalize_game($game, $teamsIndex = array(), $stadiumsIndex = array()) {
        if (!is_array($game)) {
            return null;
        }
        $homeEn = wc_game_field($game, array('home_team_name_en', 'home_team', 'home_name', 'home'));
        $awayEn = wc_game_field($game, array('away_team_name_en', 'away_team', 'away_name', 'away'));
        if ($homeEn === '' && $awayEn === '') {
            return null;
        }
        $homeMeta = isset($teamsIndex[$homeEn]) ? $teamsIndex[$homeEn] : array();
        $awayMeta = isset($teamsIndex[$awayEn]) ? $teamsIndex[$awayEn] : array();
        $homeScore = wc_game_field($game, array('home_score', 'home_goals', 'score_home'));
        $awayScore = wc_game_field($game, array('away_score', 'away_goals', 'score_away'));
        $finished = wc_parse_bool(wc_game_field($game, array('finished', 'is_finished', 'status'), ''));
        if (!$finished && strtolower((string) wc_game_field($game, array('status'), '')) === 'finished') {
            $finished = true;
        }
        $elapsed = wc_game_field($game, array('time_elapsed', 'minute', 'elapsed'));
        $isLive = false;
        if (!$finished) {
            if ($elapsed !== '' && is_numeric($elapsed) && (int) $elapsed > 0) {
                $isLive = true;
            } elseif (wc_parse_bool(wc_game_field($game, array('live', 'is_live'), ''))) {
                $isLive = true;
            } elseif (strtolower((string) wc_game_field($game, array('status'), '')) === 'live') {
                $isLive = true;
            }
        }
        $localDate = wc_game_field($game, array('local_date', 'date', 'start_time', 'datetime'));
        $type = wc_game_field($game, array('type', 'stage', 'round'));
        $group = wc_game_field($game, array('group', 'group_name'));
        $id = wc_game_field($game, array('id', '_id', 'match_id'));
        $stadiumId = (string) wc_game_field($game, array('stadium_id'));
        $stadiumMeta = ($stadiumId !== '' && isset($stadiumsIndex[$stadiumId])) ? $stadiumsIndex[$stadiumId] : null;
        $venueTimezone = wc_stadium_timezone($stadiumId, $stadiumMeta);
        $stadium = wc_game_field($game, array('stadium_name_en', 'stadium', 'venue'));
        if ($stadium === '' && is_array($stadiumMeta)) {
            $stadium = isset($stadiumMeta['name_en']) ? $stadiumMeta['name_en'] : '';
        }
        return array(
            'id' => (string) $id,
            'home_en' => $homeEn,
            'away_en' => $awayEn,
            'home_np' => isset($homeMeta['name_np']) ? $homeMeta['name_np'] : wc_team_label($homeEn),
            'away_np' => isset($awayMeta['name_np']) ? $awayMeta['name_np'] : wc_team_label($awayEn),
            'home_flag' => isset($homeMeta['flag']) ? $homeMeta['flag'] : wc_game_field($game, array('home_flag')),
            'away_flag' => isset($awayMeta['flag']) ? $awayMeta['flag'] : wc_game_field($game, array('away_flag')),
            'home_score' => ($homeScore === '' || $homeScore === null) ? null : (int) $homeScore,
            'away_score' => ($awayScore === '' || $awayScore === null) ? null : (int) $awayScore,
            'finished' => $finished,
            'is_live' => $isLive,
            'time_elapsed' => $elapsed,
            'local_date' => $localDate,
            'stadium_id' => $stadiumId,
            'venue_timezone' => $venueTimezone,
            'local_date_ts' => wc_match_timestamp($localDate, $venueTimezone),
            'type' => $type,
            'type_np' => wc_stage_label_np($type),
            'group' => $group,
            'stadium' => $stadium,
            'home_scorers' => wc_game_field($game, array('home_scorers', 'home_goals_detail')),
            'away_scorers' => wc_game_field($game, array('away_scorers', 'away_goals_detail')),
            'status_np' => '',
        );
    }
}

if (!function_exists('wc_build_stadiums_index')) {
    function wc_build_stadiums_index($stadiumsPayload = null) {
        static $index = null;
        if (is_array($index)) {
            return $index;
        }
        $index = array();
        if ($stadiumsPayload === null) {
            $stadiumsPayload = wc_fetch_cached('stadiums', 3600);
        }
        $list = array();
        if (isset($stadiumsPayload['stadiums']) && is_array($stadiumsPayload['stadiums'])) {
            $list = $stadiumsPayload['stadiums'];
        } elseif (is_array($stadiumsPayload) && isset($stadiumsPayload[0])) {
            $list = $stadiumsPayload;
        }
        foreach ($list as $stadium) {
            if (!is_array($stadium)) {
                continue;
            }
            $sid = (string) wc_game_field($stadium, array('id', '_id'));
            if ($sid === '') {
                continue;
            }
            $index[$sid] = array(
                'id' => $sid,
                'name_en' => wc_game_field($stadium, array('name_en', 'fifa_name')),
                'city_en' => wc_game_field($stadium, array('city_en', 'city')),
                'country_en' => wc_game_field($stadium, array('country_en', 'country')),
                'region' => wc_game_field($stadium, array('region')),
            );
        }
        return $index;
    }
}

if (!function_exists('wc_stadium_timezone')) {
    /** IANA timezone for venue kickoff (API local_date is stadium wall-clock). */
    function wc_stadium_timezone($stadiumId, $stadiumMeta = null) {
        $stadiumId = trim((string) $stadiumId);
        $byId = array(
            '1' => 'America/Mexico_City',
            '2' => 'America/Mexico_City',
            '3' => 'America/Monterrey',
            '4' => 'America/Chicago',
            '5' => 'America/Chicago',
            '6' => 'America/Chicago',
            '7' => 'America/New_York',
            '8' => 'America/New_York',
            '9' => 'America/New_York',
            '10' => 'America/New_York',
            '11' => 'America/New_York',
            '12' => 'America/Toronto',
            '13' => 'America/Vancouver',
            '14' => 'America/Los_Angeles',
            '15' => 'America/Los_Angeles',
            '16' => 'America/Los_Angeles',
        );
        if ($stadiumId !== '' && isset($byId[$stadiumId])) {
            return $byId[$stadiumId];
        }
        if (!is_array($stadiumMeta)) {
            return 'America/New_York';
        }
        $region = strtolower(trim((string) (isset($stadiumMeta['region']) ? $stadiumMeta['region'] : '')));
        $country = strtolower(trim((string) (isset($stadiumMeta['country_en']) ? $stadiumMeta['country_en'] : '')));
        if ($region === 'western') {
            return strpos($country, 'canada') !== false ? 'America/Vancouver' : 'America/Los_Angeles';
        }
        if ($region === 'central') {
            return strpos($country, 'mexico') !== false ? 'America/Mexico_City' : 'America/Chicago';
        }
        if ($region === 'eastern') {
            return strpos($country, 'canada') !== false ? 'America/Toronto' : 'America/New_York';
        }
        return 'America/New_York';
    }
}

if (!function_exists('wc_match_timestamp')) {
    function wc_match_timestamp($localDate, $venueTimezone = null) {
        $dt = wc_datetime_kathmandu($localDate, $venueTimezone);
        return $dt ? (int) $dt->getTimestamp() : 0;
    }
}

if (!function_exists('wc_to_nepali_digits')) {
    function wc_to_nepali_digits($str) {
        $map = array('0' => '०', '1' => '१', '2' => '२', '3' => '३', '4' => '४', '5' => '५', '6' => '६', '7' => '७', '8' => '८', '9' => '९');
        return strtr((string) $str, $map);
    }
}

if (!function_exists('wc_datetime_kathmandu')) {
    /**
     * Parse API kickoff time and return Nepal (Asia/Kathmandu) DateTime.
     * worldcup26.ir local_date is venue wall-clock (m/d/Y H:i), not NPT.
     */
    function wc_datetime_kathmandu($localDate, $venueTimezone = null) {
        $localDate = trim((string) $localDate);
        if ($localDate === '') {
            return null;
        }
        $ktm = new DateTimeZone('Asia/Kathmandu');
        $isoFormats = array('Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d\TH:i:sP', 'Y-m-d\TH:i:s', 'c');
        foreach ($isoFormats as $fmt) {
            $dt = DateTime::createFromFormat($fmt, $localDate, $ktm);
            if ($dt instanceof DateTime) {
                return $dt;
            }
        }
        if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}/', $localDate)) {
            $venueTzName = $venueTimezone ? (string) $venueTimezone : 'America/New_York';
            try {
                $venueTz = new DateTimeZone($venueTzName);
            } catch (Exception $e) {
                $venueTz = new DateTimeZone('America/New_York');
            }
            $venueFormats = array('m/d/Y H:i', 'n/j/Y H:i', 'm/d/Y G:i', 'n/j/Y G:i');
            foreach ($venueFormats as $fmt) {
                $dt = DateTime::createFromFormat($fmt, $localDate, $venueTz);
                if ($dt instanceof DateTime) {
                    $dt->setTimezone($ktm);
                    return $dt;
                }
            }
        }
        return null;
    }
}

/** बिहान / दिउँसो / बेलुका / रात (Nepal wall-clock) */
if (!function_exists('wc_time_period_np')) {
    function wc_time_period_np($hour24) {
        $h = (int) $hour24;
        if ($h >= 5 && $h < 12) {
            return 'बिहान';
        }
        if ($h >= 12 && $h < 16) {
            return 'दिउँसो';
        }
        if ($h >= 16 && $h < 19) {
            return 'बेलुका';
        }
        return 'रात';
    }
}

if (!function_exists('wc_format_match_time_np')) {
    function wc_format_match_time_np($localDate, $venueTimezone = null) {
        $dt = wc_datetime_kathmandu($localDate, $venueTimezone);
        if (!$dt) {
            return '';
        }
        $hour = (int) $dt->format('G');
        $period = wc_time_period_np($hour);
        $h12 = $hour % 12;
        if ($h12 === 0) {
            $h12 = 12;
        }
        $clock = $h12 . ':' . $dt->format('i');
        return $period . ' ' . wc_to_nepali_digits($clock) . ' बजे';
    }
}

if (!function_exists('wc_format_match_date_np')) {
    function wc_format_match_date_np($localDate, $venueTimezone = null) {
        $dt = wc_datetime_kathmandu($localDate, $venueTimezone);
        if (!$dt) {
            return '';
        }
        $months = array(
            1 => 'जनवरी', 2 => 'फेब्रुअरी', 3 => 'मार्च', 4 => 'अप्रिल',
            5 => 'मे', 6 => 'जुन', 7 => 'जुलाई', 8 => 'अगस्ट',
            9 => 'सेप्टेम्बर', 10 => 'अक्टोबर', 11 => 'नोभेम्बर', 12 => 'डिसेम्बर',
        );
        $mon = (int) $dt->format('n');
        $monthLabel = isset($months[$mon]) ? $months[$mon] : $dt->format('M');
        $day = wc_to_nepali_digits((int) $dt->format('j'));
        $year = wc_to_nepali_digits($dt->format('Y'));
        return $day . ' ' . $monthLabel . ' ' . $year;
    }
}

if (!function_exists('wc_format_match_datetime_np')) {
    function wc_format_match_datetime_np($localDate, $venueTimezone = null) {
        $datePart = wc_format_match_date_np($localDate, $venueTimezone);
        $timePart = wc_format_match_time_np($localDate, $venueTimezone);
        if ($datePart === '' && $timePart === '') {
            return '';
        }
        if ($datePart === '') {
            return $timePart;
        }
        if ($timePart === '') {
            return $datePart;
        }
        return $datePart . ', ' . $timePart;
    }
}

if (!function_exists('wc_is_today_kathmandu')) {
    function wc_is_today_kathmandu($localDate, $venueTimezone = null) {
        $ts = wc_match_timestamp($localDate, $venueTimezone);
        if ($ts <= 0) {
            return false;
        }
        $tz = new DateTimeZone('Asia/Kathmandu');
        $matchDay = (new DateTime('@' . $ts))->setTimezone($tz)->format('Y-m-d');
        $today = (new DateTime('now', $tz))->format('Y-m-d');
        return $matchDay === $today;
    }
}

if (!function_exists('wc_load_dataset')) {
    function wc_load_dataset($ttl = 60, $blockRemote = true) {
        $gamesRaw = wc_fetch_cached('games', $ttl, $blockRemote);
        $teamsRaw = wc_fetch_cached('teams', $ttl, $blockRemote);
        $groupsRaw = wc_fetch_cached('groups', $ttl, $blockRemote);
        $stadiumsRaw = wc_fetch_cached('stadiums', max($ttl, 3600), $blockRemote);
        $teamsIndex = wc_build_teams_index($teamsRaw);
        $stadiumsIndex = wc_build_stadiums_index($stadiumsRaw);
        $gamesList = array();
        if (isset($gamesRaw['games']) && is_array($gamesRaw['games'])) {
            $gamesList = $gamesRaw['games'];
        } elseif (is_array($gamesRaw) && isset($gamesRaw[0])) {
            $gamesList = $gamesRaw;
        }
        $games = array();
        foreach ($gamesList as $g) {
            $n = wc_normalize_game($g, $teamsIndex, $stadiumsIndex);
            if ($n) {
                $n['status_np'] = wc_status_label_np($n);
                $games[] = $n;
            }
        }
        usort($games, function ($a, $b) {
            return $a['local_date_ts'] <=> $b['local_date_ts'];
        });
        return array(
            'games' => $games,
            'teams_index' => $teamsIndex,
            'groups_raw' => $groupsRaw,
            'updated_at' => time(),
        );
    }
}

if (!function_exists('wc_filter_live_games')) {
    function wc_filter_live_games($games) {
        $out = array();
        foreach ((array) $games as $g) {
            if (!empty($g['is_live']) && empty($g['finished'])) {
                $out[] = $g;
            }
        }
        return $out;
    }
}

if (!function_exists('wc_filter_today_games')) {
    function wc_filter_today_games($games) {
        $out = array();
        foreach ((array) $games as $g) {
            if (wc_is_today_kathmandu($g['local_date'], isset($g['venue_timezone']) ? $g['venue_timezone'] : null)) {
                $out[] = $g;
            }
        }
        return $out;
    }
}

if (!function_exists('wc_pick_featured_game')) {
    function wc_pick_featured_game($games, $pinId = '') {
        $pinId = trim((string) $pinId);
        if ($pinId !== '') {
            foreach ((array) $games as $g) {
                if ((string) $g['id'] === $pinId) {
                    return $g;
                }
            }
        }
        $live = wc_filter_live_games($games);
        if (!empty($live)) {
            return $live[0];
        }
        $today = wc_filter_today_games($games);
        if (!empty($today)) {
            foreach ($today as $g) {
                if (empty($g['finished'])) {
                    return $g;
                }
            }
            return $today[0];
        }
        foreach ((array) $games as $g) {
            if (empty($g['finished'])) {
                return $g;
            }
        }
        return !empty($games) ? $games[count($games) - 1] : null;
    }
}

if (!function_exists('wc_build_groups_tables')) {
    function wc_build_groups_tables($groupsRaw, $teamsIndex) {
        $tables = array();
        $rows = array();
        if (isset($groupsRaw['groups']) && is_array($groupsRaw['groups'])) {
            $rows = $groupsRaw['groups'];
        } elseif (is_array($groupsRaw) && isset($groupsRaw[0])) {
            $rows = $groupsRaw;
        }
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $groupKey = strtoupper(trim((string) wc_game_field($row, array('group', 'name', 'letter'))));
            if ($groupKey === '') {
                continue;
            }
            $standings = array();
            $teams = wc_game_field($row, array('teams', 'standings', 'table'));
            if (is_array($teams)) {
                foreach ($teams as $t) {
                    if (!is_array($t)) {
                        continue;
                    }
                    $name = wc_game_field($t, array('name_en', 'team_name_en', 'name', 'team'));
                    $standings[] = array(
                        'team_en' => $name,
                        'team_np' => wc_team_label($name),
                        'flag' => wc_game_field($t, array('flag', 'team_flag')),
                        'played' => (int) wc_game_field($t, array('played', 'p', 'mp'), 0),
                        'won' => (int) wc_game_field($t, array('won', 'w'), 0),
                        'draw' => (int) wc_game_field($t, array('draw', 'd', 'drawn'), 0),
                        'lost' => (int) wc_game_field($t, array('lost', 'l'), 0),
                        'gf' => (int) wc_game_field($t, array('gf', 'goals_for', 'goals'), 0),
                        'ga' => (int) wc_game_field($t, array('ga', 'goals_against'), 0),
                        'gd' => (int) wc_game_field($t, array('gd', 'goal_diff'), 0),
                        'points' => (int) wc_game_field($t, array('points', 'pts'), 0),
                    );
                }
            }
            if (empty($standings) && !empty($teamsIndex)) {
                foreach ($teamsIndex as $team) {
                    if (strtoupper((string) $team['group']) === $groupKey) {
                        $standings[] = array(
                            'team_en' => $team['name_en'],
                            'team_np' => $team['name_np'],
                            'flag' => $team['flag'],
                            'played' => 0, 'won' => 0, 'draw' => 0, 'lost' => 0,
                            'gf' => 0, 'ga' => 0, 'gd' => 0, 'points' => 0,
                        );
                    }
                }
            }
            usort($standings, function ($a, $b) {
                if ($a['points'] !== $b['points']) {
                    return $b['points'] <=> $a['points'];
                }
                if ($a['gd'] !== $b['gd']) {
                    return $b['gd'] <=> $a['gd'];
                }
                return strcmp($a['team_en'], $b['team_en']);
            });
            $tables[$groupKey] = $standings;
        }
        if (empty($tables) && !empty($teamsIndex)) {
            foreach ($teamsIndex as $team) {
                $gk = strtoupper((string) $team['group']);
                if ($gk === '') {
                    continue;
                }
                if (!isset($tables[$gk])) {
                    $tables[$gk] = array();
                }
                $tables[$gk][] = array(
                    'team_en' => $team['name_en'],
                    'team_np' => $team['name_np'],
                    'flag' => $team['flag'],
                    'played' => 0, 'won' => 0, 'draw' => 0, 'lost' => 0,
                    'gf' => 0, 'ga' => 0, 'gd' => 0, 'points' => 0,
                );
            }
            ksort($tables);
        }
        return $tables;
    }
}

if (!function_exists('wc_knockout_stages')) {
    function wc_knockout_stages() {
        return array('r32', 'r16', 'qf', 'sf', 'final');
    }
}

if (!function_exists('wc_filter_knockout_games')) {
    function wc_filter_knockout_games($games) {
        $out = array();
        foreach ((array) $games as $g) {
            $type = strtolower((string) $g['type']);
            if ($type === 'group' || $type === '') {
                continue;
            }
            $out[] = $g;
        }
        return $out;
    }
}

if (!function_exists('wc_score_line')) {
    function wc_score_line($game) {
        if ($game['home_score'] === null && $game['away_score'] === null) {
            return 'vs';
        }
        $h = $game['home_score'] === null ? '-' : (string) $game['home_score'];
        $a = $game['away_score'] === null ? '-' : (string) $game['away_score'];
        return $h . ' - ' . $a;
    }
}

if (!function_exists('wc_render_match_card')) {
    function wc_render_match_card($game, $compact = false) {
        if (!is_array($game)) {
            return '';
        }
        $cls = $compact ? 'halchal-wc-match halchal-wc-match--compact' : 'halchal-wc-match';
        $liveCls = !empty($game['is_live']) ? ' halchal-wc-match--live' : '';
        $finCls = !empty($game['finished']) ? ' halchal-wc-match--finished' : '';
        $upcomingCls = (empty($game['is_live']) && empty($game['finished'])) ? ' halchal-wc-match--upcoming' : '';
        $statusCls = !empty($game['is_live']) ? 'is-live' : (!empty($game['finished']) ? 'is-finished' : 'is-upcoming');
        ob_start();
        ?>
        <article class="<?php echo $cls . $liveCls . $finCls . $upcomingCls; ?>" data-match-id="<?php echo htmlspecialchars($game['id'], ENT_QUOTES, 'UTF-8'); ?>">
            <header class="halchal-wc-match-head">
                <span class="halchal-wc-match-stage"><?php echo htmlspecialchars($game['type_np'], ENT_QUOTES, 'UTF-8'); ?><?php if ($game['group'] !== ''): ?> · समूह <?php echo htmlspecialchars($game['group'], ENT_QUOTES, 'UTF-8'); ?><?php endif; ?></span>
                <span class="halchal-wc-match-status halchal-wc-status-pill halchal-wc-status-pill--<?php echo $statusCls; ?>"><?php echo htmlspecialchars($game['status_np'], ENT_QUOTES, 'UTF-8'); ?><?php if (!empty($game['is_live']) && $game['time_elapsed'] !== ''): ?> · <?php echo (int) $game['time_elapsed']; ?> मिनेट<?php endif; ?></span>
            </header>
            <div class="halchal-wc-match-teams">
                <div class="halchal-wc-team halchal-wc-team--home">
                    <?php if ($game['home_flag'] !== ''): ?><img src="<?php echo htmlspecialchars($game['home_flag'], ENT_QUOTES, 'UTF-8'); ?>" alt="" width="40" height="30" loading="lazy"><?php endif; ?>
                    <span class="halchal-wc-team-name"><?php echo htmlspecialchars($game['home_np'], ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <div class="halchal-wc-score" aria-label="स्कोर"><?php echo htmlspecialchars(wc_score_line($game), ENT_QUOTES, 'UTF-8'); ?></div>
                <div class="halchal-wc-team halchal-wc-team--away">
                    <?php if ($game['away_flag'] !== ''): ?><img src="<?php echo htmlspecialchars($game['away_flag'], ENT_QUOTES, 'UTF-8'); ?>" alt="" width="40" height="30" loading="lazy"><?php endif; ?>
                    <span class="halchal-wc-team-name"><?php echo htmlspecialchars($game['away_np'], ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            </div>
            <?php if (!$compact && ($game['local_date'] !== '' || $game['stadium'] !== '')): ?>
            <footer class="halchal-wc-match-meta">
                <?php if ($game['local_date'] !== ''): ?><span><i class="fa fa-clock-o"></i> <?php echo htmlspecialchars(wc_format_match_datetime_np($game['local_date'], isset($game['venue_timezone']) ? $game['venue_timezone'] : null), ENT_QUOTES, 'UTF-8'); ?></span><?php endif; ?>
                <?php if ($game['stadium'] !== ''): ?><span><i class="fa fa-map-marker"></i> <?php echo htmlspecialchars($game['stadium'], ENT_QUOTES, 'UTF-8'); ?></span><?php endif; ?>
            </footer>
            <?php endif; ?>
        </article>
        <?php
        return trim(ob_get_clean());
    }
}
