<?php
/**
 * Configurazione semplice per l'applicazione catalogo
 */
class SimpleConfig {
    const PAGE_SIZE = 50; // Aumentato da 20 a 50 come richiesto
    const MAX_SHOW_ALL_LIMIT = 1000; // Limite sicuro per "Mostra tutto"
    const SEARCH_MIN_LENGTH = 1;
    const LARGE_DATASET_THRESHOLD = 10000; // Soglia per dataset grandi
    const BATCH_LOAD_SIZE = 2000; // Dimensione batch per caricamenti grandi
    
    public static function getJavaScriptConfig() {
        return [
            'pageSize' => self::PAGE_SIZE,
            'maxShowAllLimit' => self::MAX_SHOW_ALL_LIMIT,
            'searchMinLength' => self::SEARCH_MIN_LENGTH,
            'largeDatasetThreshold' => self::LARGE_DATASET_THRESHOLD,
            'hoverDelayMs' => 300, // Delay per l'anteprima hover
            'batchRenderSize' => 150, // Aumentato da 100 a 150 per migliore performance
            'searchDebounceMs' => 300, // Delay per il debounce della ricerca
            'batchLoadSize' => self::BATCH_LOAD_SIZE // Dimensione batch per caricamenti grandi
        ];
    }
    
    public static function getMaxSafeLoad() {
        return self::LARGE_DATASET_THRESHOLD;
    }
}
?>
