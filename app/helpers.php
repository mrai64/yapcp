<?php

/**
 * TODO serve un sistema per rilevare la presenza di una funzione _()
 *   e non a runtime
 */

if (! function_exists('_')) {
    function _(...$args)
    {
        throw new \LogicException(
            "Funzione _() non valida usata al posto di __(). Correggere la sintassi nel file."
        );
    }
}
