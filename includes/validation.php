<?php
defined( 'ABSPATH' ) || exit;

/** Return ISO date or an empty string for invalid values. ACF stores dates as Ymd. */
function bb_core_date( $value ) {
    if ( ! is_string( $value ) || ! preg_match( '/^(\d{4})-?(\d{2})-?(\d{2})$/', $value, $matches ) ) {
        return '';
    }
    if ( ! checkdate( (int) $matches[2], (int) $matches[3], (int) $matches[1] ) ) {
        return '';
    }
    return $matches[1] . '-' . $matches[2] . '-' . $matches[3];
}

function bb_core_http_url( $value ) {
    if ( ! is_string( $value ) || ! filter_var( $value, FILTER_VALIDATE_URL ) ) {
        return false;
    }
    return in_array( strtolower( (string) wp_parse_url( $value, PHP_URL_SCHEME ) ), array( 'http', 'https' ), true );
}

function bb_core_validate_field( $valid, $value, $field, $input ) {
    if ( true !== $valid || 0 !== strpos( $field['name'], 'bb_' ) || '' === $value || null === $value ) {
        return $valid;
    }
    if ( 'url' === $field['type'] && ! bb_core_http_url( $value ) ) {
        return 'Usá una URL completa con http o https.';
    }
    if ( 'number' === $field['type'] ) {
        if ( ! is_numeric( $value ) || ! is_finite( (float) $value ) ) {
            return 'Ingresá un número válido.';
        }
        if ( isset( $field['min'] ) && (float) $value < (float) $field['min'] ) {
            return 'El valor debe ser mayor o igual a ' . $field['min'] . '.';
        }
        if ( isset( $field['max'] ) && (float) $value > (float) $field['max'] ) {
            return 'El valor debe ser menor o igual a ' . $field['max'] . '.';
        }
        if ( isset( $field['step'] ) && 1 === $field['step'] && (float) $value !== floor( (float) $value ) ) {
            return 'Ingresá un número entero.';
        }
    }
    if ( 'date_picker' === $field['type'] && ! bb_core_date( $value ) ) {
        return 'Ingresá una fecha válida.';
    }
    if ( in_array( $field['type'], array( 'select', 'checkbox' ), true ) && isset( $field['choices'] ) ) {
        foreach ( (array) $value as $selection ) {
            if ( ! is_scalar( $selection ) || ! array_key_exists( (string) $selection, $field['choices'] ) ) {
                return 'Elegí una de las opciones disponibles.';
            }
        }
    }
    if ( 'taxonomy' === $field['type'] ) {
        foreach ( (array) $value as $term_id ) {
            if ( ! $term_id ) {
                continue;
            }
            $term = get_term( absint( $term_id ), $field['taxonomy'] );
            if ( ! $term || is_wp_error( $term ) ) {
                return 'La clasificación elegida no pertenece a esta taxonomía.';
            }
        }
        if ( 'select' === $field['field_type'] && count( (array) $value ) > 1 ) {
            return 'Elegí un solo valor.';
        }
    }
    return $valid;
}
add_filter( 'acf/validate_value', 'bb_core_validate_field', 20, 4 );

/** Cross-field rules shared with importers; importers must call this explicitly. */
function bb_core_validate_submission( array $values ) {
    $errors = array();
    $today = current_time( 'Y-m-d' );
    if ( array_key_exists( 'bb_offer_price', $values ) ) {
        if ( empty( $values['bb_offer_is_demo'] ) && ! bb_core_http_url( $values['bb_offer_url'] ?? '' ) ) {
            $errors['bb_offer_url'] = 'Una oferta real necesita el enlace al anuncio original.';
        }
        $checked = bb_core_date( $values['bb_offer_checked_at'] ?? '' );
        $seen = bb_core_date( $values['bb_offer_first_seen'] ?? '' );
        $expires = bb_core_date( $values['bb_offer_expires_at'] ?? '' );
        if ( 'available' === ( $values['bb_offer_status'] ?? '' ) && empty( $values['bb_offer_is_demo'] ) && ! $checked ) {
            $errors['bb_offer_checked_at'] = 'Revisá la publicación antes de marcarla disponible.';
        }
        if ( $checked && $checked > $today ) {
            $errors['bb_offer_checked_at'] = 'La revisión no puede estar en el futuro.';
        }
        if ( $seen && $seen > $today ) {
            $errors['bb_offer_first_seen'] = 'La detección no puede estar en el futuro.';
        }
        if ( $seen && $checked && $checked < $seen ) {
            $errors['bb_offer_checked_at'] = 'La revisión no puede ser anterior a la detección.';
        }
        if ( $expires && $checked && $expires < $checked ) {
            $errors['bb_offer_expires_at'] = 'El vencimiento no puede ser anterior a la revisión.';
        }
        if ( ! empty( $values['bb_offer_price_reference'] ) ) {
            $reference = bb_core_get_price_reference( absint( $values['bb_offer_price_reference'] ) );
            $reason = bb_core_reference_mismatch( $reference, $values );
            if ( $reason ) {
                $errors['bb_offer_price_reference'] = $reason;
            }
        }
    }
    if ( array_key_exists( 'bb_reference_mid', $values ) ) {
        $low = (float) ( $values['bb_reference_low'] ?? 0 );
        $mid = (float) ( $values['bb_reference_mid'] ?? 0 );
        $high = (float) ( $values['bb_reference_high'] ?? 0 );
        if ( $low <= 0 || $mid < $low || $high < $mid ) {
            $errors['bb_reference_mid'] = 'Usá valores positivos en este orden: inferior ≤ central ≤ superior.';
        }
        $observed = bb_core_date( $values['bb_reference_observed_at'] ?? '' );
        $until = bb_core_date( $values['bb_reference_valid_until'] ?? '' );
        if ( ! $until ) {
            $errors['bb_reference_valid_until'] = 'Indicá hasta cuándo es válida la referencia.';
        } elseif ( $observed && $until < $observed ) {
            $errors['bb_reference_valid_until'] = 'La vigencia no puede terminar antes de la observación.';
        }
        if ( $observed && $observed > $today ) {
            $errors['bb_reference_observed_at'] = 'La observación no puede estar en el futuro.';
        }
        if ( empty( $values['bb_reference_is_demo'] ) ) {
            if ( (int) ( $values['bb_reference_sample_size'] ?? 0 ) < 1 ) {
                $errors['bb_reference_sample_size'] = 'Una referencia real necesita al menos un comparable.';
            }
            if ( ! $observed ) {
                $errors['bb_reference_observed_at'] = 'Indicá la fecha de observación de los comparables.';
            }
            if ( ! trim( (string) ( $values['bb_reference_sources'] ?? '' ) ) ) {
                $errors['bb_reference_sources'] = 'Documentá las fuentes y el método de comparación.';
            }
        }
    }
    if ( array_key_exists( 'bb_location_latitude', $values ) || array_key_exists( 'bb_location_longitude', $values ) ) {
        $lat_empty = '' === (string) ( $values['bb_location_latitude'] ?? '' );
        $lon_empty = '' === (string) ( $values['bb_location_longitude'] ?? '' );
        if ( $lat_empty !== $lon_empty ) {
            $errors[ $lat_empty ? 'bb_location_latitude' : 'bb_location_longitude' ] = 'Cargá ambas coordenadas o dejá ambas vacías.';
        }
    }
    return $errors;
}

function bb_core_validate_acf_submission() {
    // ACF performs its own capability and nonce checks before saving.
    if ( empty( $_POST['acf'] ) || ! is_array( $_POST['acf'] ) ) {
        return;
    }
    $values = array();
    foreach ( wp_unslash( $_POST['acf'] ) as $key => $value ) {
        $field = acf_get_field( $key );
        if ( $field && 0 === strpos( $field['name'], 'bb_' ) ) {
            $values[ $field['name'] ] = $value;
        }
    }
    foreach ( bb_core_validate_submission( $values ) as $name => $message ) {
        acf_add_validation_error( 'acf[field_' . $name . ']', $message );
    }
}
add_action( 'acf/validate_save_post', 'bb_core_validate_acf_submission', 20 );
