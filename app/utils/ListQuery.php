<?php

namespace app\utils;

final class ListQuery
{
    private const SORTABLE = [
        'id', 'name', 'username', 'email', 'species', 'price', 'created_at',
        'appointment_date', 'invoice_date', 'status', 'payment_status', 'service_name',
        'animal_name', 'client_name', 'veterinarian_username', 'full_name', 'label', 'deleted_at', 'is_published', 'total_amount', 'reference', 'species', 'age', 'sexe', 'poids', 'client_username', 'motif', 'service_summary', 'category', 'telephone', 'description', 'paid_amount', 'remaining_amount', 'payment_method', 'quantity', 'unit_price', 'subtotal', 'amount',
    ];

    public static function apply(array $rows, array $input): array
    {
        $query = self::scalar($input['q'] ?? '');
        $status = self::scalar($input['status'] ?? '');
        $category = self::scalar($input['category'] ?? '');
        $start = self::validDate($input['start_date'] ?? '');
        $end = self::validDate($input['end_date'] ?? '');
        $filtered = array_values(array_filter($rows, static function (array $row) use ($query, $status, $category, $start, $end): bool {
            if ($query !== '' && stripos(self::normalize(implode(' ', array_map('strval', $row))), self::normalize($query)) === false) return false;
            $statusValue = (string) ($row['status'] ?? $row['payment_status'] ?? (isset($row['is_published']) ? ((int) $row['is_published'] === 1 ? 'Publié' : 'Non publié') : ''));
            if ($status !== '' && strcasecmp($statusValue, $status) !== 0) return false;
            $categoryValue = (string) ($row['category'] ?? $row['species'] ?? $row['role'] ?? $row['service_name'] ?? $row['service_summary'] ?? $row['payment_method'] ?? (isset($row['is_published']) ? ((int) $row['is_published'] === 1 ? 'Publié' : 'Non publié') : ''));
            if ($category !== '' && strcasecmp($categoryValue, $category) !== 0) return false;
            $dateValue = (string) ($row['appointment_date'] ?? $row['invoice_date'] ?? $row['payment_date'] ?? $row['created_at'] ?? $row['deleted_at'] ?? '');
            if ($start !== '' && ($dateValue === '' || substr($dateValue, 0, 10) < $start)) return false;
            if ($end !== '' && ($dateValue === '' || substr($dateValue, 0, 10) > $end)) return false;
            return true;
        }));

        $sort = self::scalar($input['sort'] ?? '');
        if ($sort !== '' && in_array($sort, self::SORTABLE, true) && $filtered !== []) {
            $direction = strtolower(self::scalar($input['dir'] ?? 'asc')) === 'desc' ? -1 : 1;
            usort($filtered, static fn (array $a, array $b): int => strnatcasecmp(self::sortValue($a, $sort), self::sortValue($b, $sort)) * $direction);
        }
        return $filtered;
    }

    public static function values(array $rows, array $keys): array
    {
        $values = [];
        foreach ($rows as $row) foreach ($keys as $key) {
            $value = trim((string) ($row[$key] ?? ''));
            if ($value !== '') $values[$value] = true;
        }
        $result = array_keys($values);
        natcasesort($result);
        return array_values($result);
    }

    public static function prepare(array $rows, array $input, array $categoryKeys = []): array
    {
        $state = self::state($input);
        $categories = self::values($rows, $categoryKeys);
        $statuses = self::values($rows, ['status', 'payment_status']);
        if ($rows !== [] && array_key_exists('is_published', $rows[0])) $statuses = array_values(array_unique(array_map(static fn ($value) => (int) $value === 1 ? 'Publié' : 'Non publié', self::values($rows, ['is_published']))));
        return [
            'rows' => self::apply($rows, $state),
            'state' => $state,
            'statuses' => $statuses,
            'categories' => $categories,
            'hasDate' => $rows !== [] && (bool) array_intersect(['created_at', 'appointment_date', 'invoice_date', 'payment_date', 'deleted_at'], array_keys($rows[0])),
            'sortOptions' => self::sortOptions($rows),
        ];
    }

    public static function state(array $input): array
    {
        return [
            'q' => substr(self::scalar($input['q'] ?? ''), 0, 200), 'status' => self::scalar($input['status'] ?? ''),
            'category' => self::scalar($input['category'] ?? ''), 'start_date' => self::validDate($input['start_date'] ?? ''),
            'end_date' => self::validDate($input['end_date'] ?? ''), 'sort' => self::scalar($input['sort'] ?? ''),
            'dir' => strtolower(self::scalar($input['dir'] ?? 'asc')) === 'desc' ? 'desc' : 'asc',
        ];
    }

    private static function scalar($value): string { return is_scalar($value) ? trim((string) $value) : ''; }
    private static function normalize(string $value): string { return iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) ?: $value; }
    private static function sortValue(array $row, string $sort): string
    {
        if ($sort === 'name') return (string) ($row['name'] ?? $row['full_name'] ?? $row['label'] ?? trim(($row['prenom'] ?? '') . ' ' . ($row['nom'] ?? '')) ?? '');
        return (string) ($row[$sort] ?? '');
    }
    private static function sortOptions(array $rows): array
    {
        if ($rows === []) return [];
        $keys = array_keys($rows[0]);
        $options = [];
        foreach (['name'=>'Nom', 'username'=>'Identifiant', 'email'=>'E-mail', 'telephone'=>'Téléphone', 'species'=>'Espèce', 'age'=>'Âge', 'sexe'=>'Sexe', 'poids'=>'Poids', 'description'=>'Description', 'is_published'=>'Publication', 'service_name'=>'Service', 'service_summary'=>'Services', 'client_name'=>'Client', 'client_username'=>'Client', 'animal_name'=>'Animal', 'veterinarian_username'=>'Vétérinaire', 'full_name'=>'Nom complet', 'category'=>'Catégorie', 'created_at'=>'Date de création', 'deleted_at'=>'Date d’archivage', 'appointment_date'=>'Date du rendez-vous', 'invoice_date'=>'Date de facture', 'payment_date'=>'Date de paiement', 'status'=>'Statut', 'payment_status'=>'Paiement', 'payment_method'=>'Mode de paiement', 'price'=>'Prix', 'total_amount'=>'Montant', 'paid_amount'=>'Payé', 'remaining_amount'=>'Reste à payer', 'quantity'=>'Quantité', 'unit_price'=>'Prix unitaire', 'subtotal'=>'Sous-total', 'amount'=>'Montant', 'reference'=>'Référence', 'motif'=>'Motif', 'id'=>'Identifiant'] as $key => $label) {
            if (in_array($key, $keys, true) || ($key === 'name' && (in_array('nom', $keys, true) || in_array('full_name', $keys, true) || in_array('label', $keys, true)))) $options[$key] = $label;
        }
        return $options;
    }
    private static function validDate($value): string
    {
        $date = self::scalar($value);
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $parsed && $parsed->format('Y-m-d') === $date ? $date : '';
    }
}
