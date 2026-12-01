<?php

/**
 * Ayudas de presentación para pagos e historiales.
 * Se cargan con: helper('muvi');
 */

if (! function_exists('fecha_cine')) {
    /**
     * Las fechas de creación se guardan en UTC (App::$appTimezone):
     * acá se muestran en la hora del cine.
     */
    function fecha_cine(?string $utc, string $formato = 'd/m/Y H:i'): string
    {
        if (empty($utc)) {
            return '—';
        }

        try {
            return (new \DateTime($utc, new \DateTimeZone('UTC')))
                ->setTimezone(new \DateTimeZone('America/Argentina/Buenos_Aires'))
                ->format($formato);
        } catch (\Throwable $e) {
            return (string) $utc;
        }
    }
}

if (! function_exists('funcion_texto')) {
    /** "27/11/2026 20:30 hs · Sala 1" (vacío si el pago no tiene función). */
    function funcion_texto(array $pago): string
    {
        if (empty($pago['funcion_fecha'])) {
            return '';
        }

        $fecha = date('d/m/Y', strtotime($pago['funcion_fecha']));
        if (! empty($pago['funcion_hora'])) {
            $fecha .= ' ' . substr($pago['funcion_hora'], 0, 5) . ' hs';
        }

        return empty($pago['sala']) ? $fecha : $fecha . ' · ' . $pago['sala'];
    }
}

if (! function_exists('combos_lineas')) {
    /** ["2 × Pochoclo + Gaseosa", ...] (sin escapar: usar esc() en la vista). */
    function combos_lineas(array $combos): array
    {
        $lineas = [];
        foreach ($combos as $combo) {
            $lineas[] = (int) $combo['cantidad'] . ' × ' . $combo['comida'] . ' + ' . $combo['bebida'];
        }

        return $lineas;
    }
}

if (! function_exists('clase_estado_pago')) {
    /** Sufijo de color (success / warning / secondary) según el estado del pago. */
    function clase_estado_pago(?string $estado): string
    {
        switch (strtolower(trim((string) $estado))) {
            case 'pagado':
                return 'success';
            case 'pendiente':
                return 'warning';
            default:
                return 'secondary';
        }
    }
}

if (! function_exists('dinero')) {
    /** 15000 => "$15.000,00" */
    function dinero($monto): string
    {
        return '$' . number_format((float) $monto, 2, ',', '.');
    }
}
