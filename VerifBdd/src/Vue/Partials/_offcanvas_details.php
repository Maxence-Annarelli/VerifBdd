<div id="offcanvas-overlay" class="offcanvas-overlay" onclick="fermerPanneauDetails()"></div>

<div id="offcanvas-panel" class="offcanvas-panel">
    
    <div class="offcanvas-header">
        <div>
            <h2 id="oc-username" class="oc-title">NOM_UTILISATEUR</h2>
            <div class="oc-header-meta">
                <span id="oc-status" class="oc-badge">STATUT</span>
                <small id="oc-lastlogin" class="oc-date">Dernière co: ...</small>
            </div>
        </div>
        <button class="btn-close-oc" onclick="fermerPanneauDetails()">✕</button>
    </div>

    <div class="offcanvas-body">
        <h3 class="oc-section-title">Rôles Actifs</h3>
        <div id="oc-roles-container" class="oc-roles-grid">
            </div>

        <h3 class="oc-section-title oc-mt-20">Paramètres Système (DBA_USERS)</h3>
        
        <table class="oc-system-table">
            <tbody>
                <tr><td colspan="2" class="oc-table-divider">Identité & Nature</td></tr>
                <tr><td>Compte Système (Oracle)</td><td id="oc-systeme">...</td></tr>
                <tr><td>Portée du compte</td><td id="oc-common">...</td></tr>
                <tr><td>Date de création</td><td id="oc-created">...</td></tr>
                
                <tr><td colspan="2" class="oc-table-divider">Authentification & Sécurité</td></tr>
                <tr><td>Type d'authentification</td><td id="oc-auth">...</td></tr>
                <tr><td>Versions de hachage</td><td id="oc-hash">...</td></tr>
                <tr><td>Profil de sécurité</td><td id="oc-profil">...</td></tr>
                <tr><td>Mdp modifié le</td><td id="oc-mdp-change">...</td></tr>
                <tr><td>Expiration prévue</td><td id="oc-expire">...</td></tr>
                
                <tr><td colspan="2" class="oc-table-divider">Espace & Options</td></tr>
                <tr><td>Tablespace par défaut</td><td id="oc-tb-def">...</td></tr>
                <tr><td>Tablespace temporaire</td><td id="oc-tb-temp">...</td></tr>
                <tr><td>Édition (EBR) activée</td><td id="oc-edition">...</td></tr>
            </tbody>
        </table>
    </div>
</div>