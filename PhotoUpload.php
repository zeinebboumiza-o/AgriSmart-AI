<?php

class PhotoUpload
{
    public const TAILLE_MAX = 2097152;   // 2 Mo
    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    /** Vrai si l'utilisateur a choisi un fichier. */
    public static function fourni(?array $f): bool
    {
        return $f !== null && ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    }

    /** @return string[] erreurs (tableau vide si la photo est valide ou absente) */
    public static function valider(?array $f): array
    {
        if (!self::fourni($f)) {
            return [];
        }
        if (is_array($f['error'])) {
            return ['Une seule photo est autorisée.'];
        }
        if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || (int) $f['size'] > self::TAILLE_MAX) {
            return ['La photo ne doit pas dépasser 2 Mo.'];
        }
        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            return ['L\'envoi de la photo a échoué. Veuillez réessayer.'];
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!isset(self::TYPES[$mime]) || @getimagesize($f['tmp_name']) === false) {
            return ['La photo doit être une image JPG, PNG ou WEBP.'];
        }
        return [];
    }

    /** Enregistre une photo déjà validée et renvoie son nom de fichier. */
    public static function enregistrer(array $f): string
    {
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        $nom = bin2hex(random_bytes(16)) . '.' . self::TYPES[$mime];
        if (!is_dir(self::dossier())) {
            mkdir(self::dossier(), 0775, true);
        }
        if (!move_uploaded_file($f['tmp_name'], self::dossier() . '/' . $nom)) {
            throw new RuntimeException('Impossible d\'enregistrer la photo (droits du dossier models/uploads/ ?).');
        }
        return $nom;
    }

    public static function chemin(string $nom): string
    {
        return self::dossier() . '/' . basename($nom);
    }

    public static function supprimer(?string $nom): void
    {
        if ($nom !== null && is_file(self::chemin($nom))) {
            unlink(self::chemin($nom));
        }
    }

    private static function dossier(): string
    {
        return __DIR__ . '/../models/uploads/observations';
    }
}
