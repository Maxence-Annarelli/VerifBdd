<?php

namespace App\VerifBdd\Lib;

/**
 * Classe Psr4AutoloaderClass
 * Construction des différents namespaces selon la norme PSR-4.
 * Permet de charger automatiquement les fichiers de classe sans utiliser de "require" manuels.
 */
class Psr4AutoloaderClass
{
    /**
     * @var array Tableau associatif stockant les préfixes de namespace comme clés 
     * et des tableaux de répertoires de base comme valeurs.
     */
    protected array $prefixes = [];

    /**
     * Enregistre la méthode 'loadClass' de cette instance dans la pile d'autoloading SPL de PHP.
     * * @return void
     */
    public function register(): void
    {
        spl_autoload_register([$this, 'loadClass']);
    }

    /**
     * Associe un préfixe d'espace de noms (namespace) à un répertoire de base.
     *
     * @param string $prefix   Le préfixe de l'espace de noms (ex: 'App\VerifBdd\').
     * @param string $base_dir Le chemin absolu vers le répertoire contenant les classes de ce namespace.
     * @param bool   $prepend  Si true, ajoute le répertoire au début de la pile pour ce préfixe 
     * (utile pour surcharger une classe). Par défaut: false.
     * @return void
     */
    public function addNamespace(string $prefix, string $base_dir, bool $prepend = false): void
    {
        // Normalisation du namespace (ajout de l'antislash final si manquant)
        $prefix = trim($prefix, '\\') . '\\';
        
        // Normalisation du chemin du répertoire (ajout du séparateur final si manquant)
        $base_dir = rtrim($base_dir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

        // Initialisation du tableau pour ce préfixe s'il n'existe pas encore
        if (isset($this->prefixes[$prefix]) === false) {
            $this->prefixes[$prefix] = [];
        }

        // Ajout du répertoire à la liste des chemins possibles pour ce préfixe
        if ($prepend) {
            array_unshift($this->prefixes[$prefix], $base_dir);
        } else {
            array_push($this->prefixes[$prefix], $base_dir);
        }
    }

    /**
     * Tente de charger le fichier correspondant au nom complet de la classe fournie.
     * Cette méthode est appelée automatiquement par PHP grâce à register().
     *
     * @param string $class Le nom complet de la classe (ex: 'App\VerifBdd\Controleur\ControleurAudit').
     * @return bool|string Le chemin absolu du fichier s'il a été chargé, sinon false.
     */
    public function loadClass(string $class): bool|string
    {
        $prefix = $class;

        // Parcours du nom de la classe à l'envers pour trouver un préfixe mappé
        while (false !== $pos = strrpos($prefix, '\\')) {
            // Extraction du préfixe de namespace et de la classe relative
            $prefix = substr($class, 0, $pos + 1);
            $relative_class = substr($class, $pos + 1);
            
            // Tentative de chargement du fichier mappé
            $mapped_file = $this->loadMappedFile($prefix, $relative_class);
            if ($mapped_file) {
                return $mapped_file;
            }
            
            // Si échec, on enlève l'antislash final pour la prochaine itération
            $prefix = rtrim($prefix, '\\');
        }

        return false; // Aucun fichier correspondant trouvé
    }

    /**
     * Charge le fichier correspondant à un préfixe de namespace et une classe relative.
     *
     * @param string $prefix         Le préfixe de namespace.
     * @param string $relative_class Le nom de la classe sans son préfixe.
     * @return bool|string Le chemin du fichier s'il est chargé, sinon false.
     */
    protected function loadMappedFile(string $prefix, string $relative_class): bool|string
    {
        // Vérifie si des répertoires sont associés à ce préfixe
        if (isset($this->prefixes[$prefix]) === false) {
            return false;
        }

        // Parcourt les répertoires de base associés à ce préfixe
        foreach ($this->prefixes[$prefix] as $base_dir) {
            // Construction du chemin complet vers le fichier cible
            $file = $base_dir
                  . str_replace('\\', '/', $relative_class)
                  . '.php';

            // Si le fichier est requis avec succès, on retourne son chemin
            if ($this->requireFile($file)) {
                return $file;
            }
        }

        return false;
    }

    /**
     * Incorpore le fichier s'il existe sur le système de fichiers.
     *
     * @param string $file Le chemin absolu vers le fichier à inclure.
     * @return bool True si le fichier existe et a été inclus, sinon false.
     */
    protected function requireFile(string $file): bool
    {
        if (file_exists($file)) {
            require $file;
            return true;
        }
        return false;
    }
}