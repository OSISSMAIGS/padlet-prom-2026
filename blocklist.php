<?php
/**
 * blocklist.php — Configurable list of banned words and helper.
 *
 * Add words to the `$BLOCKLIST` array. Matching is case-insensitive
 * and uses word boundaries to avoid partial matches.
 */

$BLOCKLIST = ['babi', 'pilat', 'ngentot', 'anjing', 'anjay', 'memek', 'kontol', 'ngentod', 'p1lat', 'p1l4t', 'm3m3k', 'lolo', 'buyan', 'kampang', 'k4mp4ng', 'pepek', 'p3p3k', 'lonte', 'lont3', 'k0ntol', 'kont0l', 'niggers', 'nigger','nigga','negros','negro','retard', 'shit','motherfucker', 'fuck', 'sex', 'penis', 'pussy', 'vagina','yatim','piatu','tai','bengak','tolol','goblok','idiot','bangsat','bitch','bangsat','k0nt0l','peler','pler','jembut','jembud','jembod','berengsek','brengsek','tai','t41','ta1','t4i','bacot','bac0t','b4cot','b4c0t','cibai','berok'];

/**
 * Find blocked words present in a text.
 *
 * @param string $text
 * @param array $blocklist
 * @return array  list of matched words (unique, lowercase)
 */
function find_blocked_words(string $text, array $blocklist): array {
    $found = [];
    foreach ($blocklist as $w) {
        $w = trim((string)$w);
        if ($w === '') { continue; }
        // Use word boundaries and case-insensitive match
        $pattern = '/\b' . preg_quote($w, '/') . '\b/iu';
        if (preg_match($pattern, $text)) {
            $found[] = mb_strtolower($w);
        }
    }
    return array_values(array_unique($found));
}

?>
