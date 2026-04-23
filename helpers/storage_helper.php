<?php
/**
 * STORAGE HELPER - Gerenciamento de pastas e arquivos
 */

class StorageHelper {
    
    private static $baseDir = __DIR__ . '/../uploads/';
    
    /**
     * Garante que todas as pastas necessárias existem
     */
    public static function ensureDirectories() {
        $dirs = [
            self::$baseDir,
            self::$baseDir . 'fake/',
            self::$baseDir . 'real/',
            self::$baseDir . 'transformed/',
            self::$baseDir . 'html5_creatives/',
        ];
        
        foreach ($dirs as $dir) {
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
                @chmod($dir, 0755);
            }
        }
        
        return true;
    }
    
    /**
     * Retorna caminho da pasta fake
     */
    public static function getFakeDir() {
        self::ensureDirectories();
        return self::$baseDir . 'fake/';
    }
    
    /**
     * Retorna caminho da pasta real
     */
    public static function getRealDir() {
        self::ensureDirectories();
        return self::$baseDir . 'real/';
    }
    
    /**
     * Retorna caminho da pasta transformed
     */
    public static function getTransformedDir() {
        self::ensureDirectories();
        return self::$baseDir . 'transformed/';
    }
    
    /**
     * Retorna caminho da pasta html5_creatives
     */
    public static function getHtml5Dir() {
        self::ensureDirectories();
        return self::$baseDir . 'html5_creatives/';
    }
    
    /**
     * Salva arquivo fake
     */
    public static function saveFakeFile($tmpPath, $originalName) {
        $ext = pathinfo($originalName, PATHINFO_EXTENSION);
        $fileName = 'fake_' . uniqid() . '.' . $ext;
        $destination = self::getFakeDir() . $fileName;
        
        if (move_uploaded_file($tmpPath, $destination)) {
            return $destination;
        }
        
        return false;
    }
    
    /**
     * Salva arquivo real (original)
     */
    public static function saveRealFile($tmpPath, $originalName) {
        $ext = pathinfo($originalName, PATHINFO_EXTENSION);
        $fileName = 'real_original_' . uniqid() . '.' . $ext;
        $destination = self::getRealDir() . $fileName;
        
        if (move_uploaded_file($tmpPath, $destination)) {
            return $destination;
        }
        
        return false;
    }
    
    /**
     * Move arquivo para pasta real (se não estiver lá)
     */
    public static function moveToRealDir($filePath) {
        if (strpos($filePath, '/real/') !== false) {
            // Já está na pasta real
            return $filePath;
        }
        
        $fileName = basename($filePath);
        $destination = self::getRealDir() . $fileName;
        
        if (file_exists($filePath) && copy($filePath, $destination)) {
            unlink($filePath); // Remove original
            return $destination;
        }
        
        return $filePath;
    }
    
    /**
     * Converte caminho local para URL
     */
    public static function pathToUrl($filePath) {
        $basePath = realpath(__DIR__ . '/../uploads/');
        $realPath = realpath($filePath);
        
        if ($realPath && strpos($realPath, $basePath) === 0) {
            $relativePath = str_replace($basePath, '', $realPath);
            $relativePath = str_replace('\\', '/', $relativePath);
            return '/uploads' . $relativePath;
        }
        
        return $filePath;
    }
    
    /**
     * Retorna URL pública do arquivo
     */
    public static function getPublicUrl($filePath, $baseUrl = null) {
        if (empty($baseUrl)) {
            $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") 
                      . "://" . $_SERVER['HTTP_HOST'];
        }
        
        $relativePath = self::pathToUrl($filePath);
        return $baseUrl . $relativePath;
    }
}
