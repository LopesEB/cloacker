<?php
/**
 * MEDIA TRANSFORMER - Modificador de Vídeo/Imagem
 * Altera arquivos para evitar detecção de bots
 * Mantém qualidade visual/auditiva
 */

class MediaTransformer {
    
    private static $uploadsDir = __DIR__ . '/../uploads/';
    private static $transformedDir = __DIR__ . '/../uploads/transformed/';
    
    /**
     * Inicializa diretórios
     */
    private static function init() {
        if (!file_exists(self::$transformedDir)) {
            mkdir(self::$transformedDir, 0755, true);
        }
    }
    
    /**
     * Transforma imagem (adiciona ruído imperceptível)
     * 
     * @param string $inputPath Caminho da imagem original
     * @param int $intensity Intensidade 1-10
     * @return string|false Caminho da imagem transformada ou false
     */
    public static function transformImage($inputPath, $intensity = 5) {
        self::init();
        
        if (!file_exists($inputPath)) {
            return false;
        }
        
        // Detecta tipo de imagem
        $imageInfo = getimagesize($inputPath);
        if (!$imageInfo) return false;
        
        $imageType = $imageInfo[2];
        
        // Carrega imagem
        switch ($imageType) {
            case IMAGETYPE_JPEG:
                $image = imagecreatefromjpeg($inputPath);
                break;
            case IMAGETYPE_PNG:
                $image = imagecreatefrompng($inputPath);
                break;
            case IMAGETYPE_GIF:
                $image = imagecreatefromgif($inputPath);
                break;
            case IMAGETYPE_WEBP:
                $image = imagecreatefromwebp($inputPath);
                break;
            default:
                return false;
        }
        
        if (!$image) return false;
        
        $width = imagesx($image);
        $height = imagesy($image);
        
        // Adiciona ruído pixel por pixel (muito sutil)
        $maxNoise = min(10, $intensity); // Ruído máximo de +/-10
        
        for ($x = 0; $x < $width; $x += 2) { // Otimização: a cada 2 pixels
            for ($y = 0; $y < $height; $y += 2) {
                $rgb = imagecolorat($image, $x, $y);
                
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;
                
                // Adiciona ruído aleatório +/- intensity
                $r = max(0, min(255, $r + rand(-$maxNoise, $maxNoise)));
                $g = max(0, min(255, $g + rand(-$maxNoise, $maxNoise)));
                $b = max(0, min(255, $b + rand(-$maxNoise, $maxNoise)));
                
                $newColor = imagecolorallocate($image, $r, $g, $b);
                imagesetpixel($image, $x, $y, $newColor);
            }
        }
        
        // Gera nome único
        $filename = 'img_' . uniqid() . '_' . time();
        $outputPath = self::$transformedDir . $filename;
        
        // Salva com qualidade levemente reduzida para alterar hash
        switch ($imageType) {
            case IMAGETYPE_JPEG:
                $outputPath .= '.jpg';
                imagejpeg($image, $outputPath, 92); // Qualidade 92 (quase imperceptível)
                break;
            case IMAGETYPE_PNG:
                $outputPath .= '.png';
                imagepng($image, $outputPath, 8); // Compressão 8
                break;
            case IMAGETYPE_GIF:
                $outputPath .= '.gif';
                imagegif($image, $outputPath);
                break;
            case IMAGETYPE_WEBP:
                $outputPath .= '.webp';
                imagewebp($image, $outputPath, 92);
                break;
        }
        
        imagedestroy($image);
        
        // Modifica metadata EXIF
        self::modifyExif($outputPath);
        
        return $outputPath;
    }
    
    /**
     * Modifica metadata EXIF de imagem
     * 
     * @param string $imagePath
     * @return bool
     */
    private static function modifyExif($imagePath) {
        // Adiciona/modifica comentários EXIF com dados aleatórios
        $randomData = base64_encode(random_bytes(32));
        
        // Tenta usar exiftool se disponível (mais poderoso)
        // DESABILITADO: shell_exec não disponível na Hostinger
        /*
        if (function_exists('shell_exec') && shell_exec('which exiftool 2>/dev/null')) {
            $command = sprintf(
                'exiftool -overwrite_original -Comment="%s" -Make="Generic" -Model="Camera-%s" "%s" 2>&1',
                $randomData,
                uniqid(),
                escapeshellarg($imagePath)
            );
            exec($command);
            return true;
        }
        */
        
        return false;
    }
    
    /**
     * Transforma vídeo (adiciona frames invisíveis e modifica metadata)
     * REQUER: FFmpeg instalado no servidor
     * 
     * @param string $inputPath
     * @param int $intensity
     * @return string|false
     */
    public static function transformVideo($inputPath, $intensity = 5) {
        self::init();
        
        if (!file_exists($inputPath)) {
            return false;
        }
        
        // Verifica se FFmpeg está disponível
        $ffmpegPath = self::getFFmpegPath();
        if (!$ffmpegPath) {
            // Fallback: apenas copia e modifica metadata básica
            return self::transformVideoBasic($inputPath);
        }
        
        $filename = 'video_' . uniqid() . '_' . time() . '.mp4';
        $outputPath = self::$transformedDir . $filename;
        
        // Técnicas de transformação:
        // 1. Re-encode com parâmetros ligeiramente diferentes
        // 2. Adiciona metadata aleatória
        // 3. Ajusta bitrate levemente
        // 4. Adiciona filtro de ruído imperceptível
        
        $filters = [];
        
        // Adiciona ruído de vídeo imperceptível
        if ($intensity >= 3) {
            $noiseLevel = min(10, $intensity);
            $filters[] = "noise=c0s={$noiseLevel}:allf=t";
        }
        
        // Ajuste de cor microscópico (imperceptível)
        if ($intensity >= 5) {
            $filters[] = "eq=contrast=1.001:brightness=0.001";
        }
        
        $filterComplex = !empty($filters) ? '-vf "' . implode(',', $filters) . '"' : '';
        
        // Metadata aleatória
        $randomComment = base64_encode(random_bytes(32));
        $randomTitle = 'Video_' . uniqid();
        
        // Comando FFmpeg
        $command = sprintf(
            '%s -i %s %s -c:v libx264 -crf 23 -preset medium -c:a aac -b:a 128k ' .
            '-metadata title="%s" -metadata comment="%s" -movflags +faststart %s 2>&1',
            escapeshellarg($ffmpegPath),
            escapeshellarg($inputPath),
            $filterComplex,
            $randomTitle,
            $randomComment,
            escapeshellarg($outputPath)
        );
        
        exec($command, $output, $returnCode);
        
        if ($returnCode !== 0 || !file_exists($outputPath)) {
            // Fallback
            return self::transformVideoBasic($inputPath);
        }
        
        return $outputPath;
    }
    
    /**
     * Transformação básica de vídeo (sem FFmpeg)
     * Apenas copia e tenta modificar metadata
     * 
     * @param string $inputPath
     * @return string|false
     */
    private static function transformVideoBasic($inputPath) {
        $filename = 'video_' . uniqid() . '_' . time() . '.mp4';
        $outputPath = self::$transformedDir . $filename;
        
        // Copia arquivo
        if (!copy($inputPath, $outputPath)) {
            return false;
        }
        
        // Tenta modificar metadata com exiftool se disponível
        // DESABILITADO: shell_exec não disponível na Hostinger
        /*
        if (function_exists('shell_exec') && shell_exec('which exiftool 2>/dev/null')) {
            $randomData = base64_encode(random_bytes(32));
            $command = sprintf(
                'exiftool -overwrite_original -Comment="%s" -Title="Video_%s" "%s" 2>&1',
                $randomData,
                uniqid(),
                escapeshellarg($outputPath)
            );
            exec($command);
        }
        */
        
        return $outputPath;
    }
    
    /**
     * Encontra caminho do FFmpeg
     * 
     * @return string|false
     */
    private static function getFFmpegPath() {
        // DESABILITADO: shell_exec não disponível na Hostinger
        // Sempre retorna false (usa fallback)
        return false;
        
        /*
        // Tenta locais comuns
        $paths = [
            '/usr/bin/ffmpeg',
            '/usr/local/bin/ffmpeg',
            'ffmpeg', // No PATH
        ];
        
        if (function_exists('shell_exec')) {
            foreach ($paths as $path) {
                $test = shell_exec("which $path 2>/dev/null");
                if (!empty($test)) {
                    return trim($test);
                }
            }
        }
        
        return false;
        */
    }
    
    /**
     * Calcula hash MD5 de arquivo
     * 
     * @param string $filePath
     * @return string
     */
    public static function getFileHash($filePath) {
        return file_exists($filePath) ? md5_file($filePath) : '';
    }
    
    /**
     * Compara dois arquivos
     * 
     * @param string $file1
     * @param string $file2
     * @return array
     */
    public static function compareFiles($file1, $file2) {
        return [
            'hash1' => self::getFileHash($file1),
            'hash2' => self::getFileHash($file2),
            'are_different' => self::getFileHash($file1) !== self::getFileHash($file2),
            'size1' => file_exists($file1) ? filesize($file1) : 0,
            'size2' => file_exists($file2) ? filesize($file2) : 0,
        ];
    }
    
    /**
     * Gera múltiplas versões de um arquivo
     * 
     * @param string $inputPath
     * @param int $count Número de versões
     * @param string $type 'image' ou 'video'
     * @return array
     */
    public static function generateVariations($inputPath, $count = 3, $type = 'image') {
        $variations = [];
        
        for ($i = 0; $i < $count; $i++) {
            $intensity = rand(3, 7); // Intensidade aleatória
            
            if ($type === 'image') {
                $result = self::transformImage($inputPath, $intensity);
            } else {
                $result = self::transformVideo($inputPath, $intensity);
            }
            
            if ($result) {
                $variations[] = [
                    'path' => $result,
                    'hash' => self::getFileHash($result),
                    'intensity' => $intensity,
                ];
            }
        }
        
        return $variations;
    }
}
