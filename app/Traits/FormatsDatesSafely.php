<?php

namespace App\Traits;

trait FormatsDatesSafely
{
    /**
     * Formate une date de manière sécurisée pour éviter les erreurs de parsing
     */
    protected function formatDateSafely($dateValue): ?string
    {
        if (empty($dateValue)) {
            return null;
        }

        // Si la date est incomplète (se termine par ':'), on la complète
        if (is_string($dateValue) && preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:$/', $dateValue)) {
            $dateValue = rtrim($dateValue, ':') . ':00';
        }

        try {
            $date = \Carbon\Carbon::parse($dateValue);
            return $date->toISOString();
        } catch (\Exception $e) {
            // Date invalide, on laisse null
            return null;
        }
    }

    /**
     * Formate les attributs d'un modèle en gérant les dates de manière sécurisée
     */
    protected function formatModelAttributes($model, array $attributes = []): array
    {
        $rawAttributes = $model->getAttributes();
        $formatted = [];

        foreach ($attributes as $key) {
            if (array_key_exists($key, $rawAttributes)) {
                if (in_array($key, ['created_at', 'updated_at', 'deleted_at'])) {
                    $formatted[$key] = $this->formatDateSafely($rawAttributes[$key]);
                } else {
                    $formatted[$key] = $rawAttributes[$key];
                }
            } else {
                $formatted[$key] = $model->$key ?? null;
            }
        }

        return $formatted;
    }
}

