<?php
/**
 * UNICODE OBFUSCATOR - Camuflador de Texto
 * Transforma texto normal em texto que bots não detectam
 * Mantém 100% de legibilidade para humanos
 */

class UnicodeObfuscator {
    
    // Mapeamento de caracteres latinos para similares cirílicos/gregos
    private static $charMap = [
        'a' => ['а', 'ɑ', 'α'],  // Cirílico, Matemático, Grego
        'A' => ['А', 'Α'],
        'e' => ['е', 'е', 'ė'],  // Cirílico
        'E' => ['Е', 'Ε'],
        'o' => ['о', 'ο', 'ο'],  // Cirílico, Grego
        'O' => ['О', 'Ο'],
        'p' => ['р', 'ρ'],       // Cirílico, Grego
        'P' => ['Р', 'Ρ'],
        'c' => ['с', 'ϲ'],       // Cirílico, Grego
        'C' => ['С', 'Ϲ'],
        'x' => ['х', 'χ'],       // Cirílico, Grego
        'X' => ['Х', 'Χ'],
        'y' => ['у', 'ɣ'],       // Cirílico
        'Y' => ['У', 'Υ'],
        'i' => ['і', 'і'],       // Cirílico
        'I' => ['І', 'Ι'],
        'j' => ['ј'],            // Cirílico
        's' => ['ѕ'],            // Cirílico
        'B' => ['В'],            // Cirílico
        'H' => ['Н'],            // Cirílico
        'K' => ['К'],            // Cirílico
        'M' => ['М'],            // Cirílico
        'T' => ['Т'],            // Cirílico
        'd' => ['ԁ'],            // Cirílico
        'g' => ['ɡ'],            // Matemático
        'h' => ['һ'],            // Cirílico
        'n' => ['ո'],            // Armênio
        'u' => ['υ'],            // Grego
        'v' => ['ν'],            // Grego
        'w' => ['ԝ'],            // Cirílico
    ];
    
    // Caracteres invisíveis para adicionar ruído
    private static $invisibleChars = [
        "\u{200B}", // Zero Width Space
        "\u{200C}", // Zero Width Non-Joiner
        "\u{200D}", // Zero Width Joiner
        "\u{FEFF}", // Zero Width No-Break Space
    ];
    
    /**
     * Obfusca texto mantendo legibilidade
     * 
     * @param string $text Texto original
     * @param int $intensity Intensidade 1-10 (padrão: 5)
     * @return string Texto obfuscado
     */
    public static function obfuscate($text, $intensity = 5) {
        if (empty($text)) return $text;
        
        $result = '';
        $length = mb_strlen($text, 'UTF-8');
        
        // Ajusta probabilidade baseado na intensidade (10% a 90%)
        $probability = min(90, max(10, $intensity * 10));
        
        for ($i = 0; $i < $length; $i++) {
            $char = mb_substr($text, $i, 1, 'UTF-8');
            $lowerChar = mb_strtolower($char, 'UTF-8');
            
            // Decide se substitui este caractere
            $shouldReplace = rand(1, 100) <= $probability;
            
            if ($shouldReplace && isset(self::$charMap[$char])) {
                // Substitui por caractere similar
                $alternatives = self::$charMap[$char];
                $result .= $alternatives[array_rand($alternatives)];
            } elseif ($shouldReplace && isset(self::$charMap[$lowerChar]) && ctype_upper($char)) {
                // Trata maiúsculas
                $alternatives = self::$charMap[mb_strtoupper($lowerChar, 'UTF-8')] ?? self::$charMap[$lowerChar];
                $result .= $alternatives[array_rand($alternatives)];
            } else {
                // Mantém caractere original
                $result .= $char;
            }
            
            // Adiciona caractere invisível aleatoriamente (menos frequente)
            if (rand(1, 100) <= ($probability / 2) && $char !== ' ') {
                $result .= self::$invisibleChars[array_rand(self::$invisibleChars)];
            }
        }
        
        return $result;
    }
    
    /**
     * Obfusca palavras específicas em um texto
     * 
     * @param string $text Texto completo
     * @param array $keywords Palavras para obfuscar
     * @param int $intensity Intensidade
     * @return string
     */
    public static function obfuscateKeywords($text, $keywords, $intensity = 7) {
        foreach ($keywords as $keyword) {
            $obfuscated = self::obfuscate($keyword, $intensity);
            // Substitui todas ocorrências (case insensitive)
            $text = preg_replace('/\b' . preg_quote($keyword, '/') . '\b/iu', $obfuscated, $text);
        }
        return $text;
    }
    
    /**
     * Gera múltiplas variações do mesmo texto
     * 
     * @param string $text
     * @param int $variations Número de variações
     * @param int $intensity
     * @return array
     */
    public static function generateVariations($text, $variations = 5, $intensity = 5) {
        $results = [];
        for ($i = 0; $i < $variations; $i++) {
            $results[] = self::obfuscate($text, $intensity);
        }
        return $results;
    }
    
    /**
     * Limpa texto obfuscado (volta ao normal)
     * Remove caracteres invisíveis
     * 
     * @param string $text
     * @return string
     */
    public static function clean($text) {
        // Remove caracteres invisíveis
        foreach (self::$invisibleChars as $invisible) {
            $text = str_replace($invisible, '', $text);
        }
        return $text;
    }
    
    /**
     * Testa se texto está obfuscado
     * 
     * @param string $text
     * @return bool
     */
    public static function isObfuscated($text) {
        // Procura por caracteres não-latinos
        return preg_match('/[\x{0400}-\x{04FF}\x{0370}-\x{03FF}]/u', $text) > 0;
    }
    
    /**
     * Estatísticas de obfuscação
     * 
     * @param string $original
     * @param string $obfuscated
     * @return array
     */
    public static function getStats($original, $obfuscated) {
        $totalChars = mb_strlen($original, 'UTF-8');
        $changedChars = 0;
        
        for ($i = 0; $i < $totalChars; $i++) {
            $charOrig = mb_substr($original, $i, 1, 'UTF-8');
            $charObfs = mb_substr($obfuscated, $i, 1, 'UTF-8');
            if ($charOrig !== $charObfs) {
                $changedChars++;
            }
        }
        
        return [
            'total_chars' => $totalChars,
            'changed_chars' => $changedChars,
            'percentage' => $totalChars > 0 ? round(($changedChars / $totalChars) * 100, 2) : 0,
            'is_obfuscated' => self::isObfuscated($obfuscated),
        ];
    }
}
