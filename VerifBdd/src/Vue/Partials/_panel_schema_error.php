<?php
/**
 * VUE PARTIAL : _panel_schema_error.php
 * Rôle : Afficher une erreur propre lorsque le schéma demandé n'existe pas
 * et lister les schémas autorisés via un conteneur défilant.
 */
?>
<div class="schema-error-panel">
    <div class="schema-error-header">
        <h2>Erreur d'accès au schéma</h2>
        <p>Le schéma <strong><?php echo htmlspecialchars($schema); ?></strong> est introuvable ou ne contient aucune table exploitable.</p>
    </div>
    
    <div class="schema-error-body">
        <p>Veuillez choisir un schéma valide à l'entrée parmi ceux associés à vos droits d'accès :</p>
        
        <div class="schema-scroll-container">
            <ul class="schema-list-vertical">
                <?php foreach ($schemasAccessibles as $schemaValide): ?>
                    <li>
                        <a href="index.php?action=changerSchema&nouveau_schema=<?php echo urlencode($schemaValide); ?>" class="schema-link-direct">
                            <svg class="icon-db" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <ellipse cx="12" cy="5" rx="9" ry="3"></ellipse>
                                <path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"></path>
                                <path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"></path>
                            </svg>
                            <span class="schema-name"><?php echo htmlspecialchars($schemaValide); ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
	<div class="schema-error-footer">
			<a href="index.php?edit=1" class="btn-return">Modifier les paramètres</a>
		</div>
</div>