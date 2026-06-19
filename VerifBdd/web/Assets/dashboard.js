/**
 * Fichier : assets/js/dashboard.js
 * Rôle : Gère l'interactivité du tableau de bord d'audit PostgreSQL
 */

/* ==========================================
   FONCTIONS GLOBALES (Appelées depuis le HTML)
   ========================================== */

function switchTable(id, btn) {
    document.querySelectorAll('.content-panel').forEach(panel => {
        panel.style.display = 'none';
    });
    const targetId = (id === 'recap') ? 'panel-recap' : 'panel-' + id;
    const targetElement = document.getElementById(targetId);
    if (targetElement) {
        targetElement.style.display = 'block';
    }
    document.querySelectorAll('.nav-item').forEach(item => {
        item.classList.remove('active');
    });
    btn.classList.add('active');
}

function toggleUserRow(rowId, arrowId) {
    const row = document.getElementById(rowId);
    const arrow = document.getElementById(arrowId);
    if (row.style.display === 'none') {
        row.style.display = 'table-row';
        arrow.classList.add('open');
    } else {
        row.style.display = 'none';
        arrow.classList.remove('open');
    }
}

function deployerDroits(bouton, event) {
    if (event) {
        event.stopPropagation();
    }
    const conteneur = bouton.parentElement;
    const badgesCaches = conteneur.querySelectorAll('.privilege-hidden');
    badgesCaches.forEach(badge => {
        badge.style.display = 'inline-block';
    });
    bouton.style.display = 'none';
    conteneur.removeAttribute('title');
}

function filtrerDroits() {
    const input = document.getElementById("search-droits");
    const filter = input.value.toLowerCase();
    const tbody = document.getElementById("table-droits-body");
    const lignes = tbody.querySelectorAll("tr:not(.accordion-detail-row)");

    lignes.forEach(ligne => {
        const texteLigne = ligne.textContent.toLowerCase();
        if (texteLigne.includes(filter)) {
            ligne.style.display = ""; 
        } else {
            ligne.style.display = "none"; 
            const match = ligne.getAttribute('onclick')?.match(/'([^']+)'/);
            if (match) {
                const detailId = match[1];
                const arrowId = match[1].replace('user-detail-', 'arrow-');
                document.getElementById(detailId).style.display = "none";
                const arrow = document.getElementById(arrowId);
                if(arrow) arrow.classList.remove('open');
            }
        }
    });
}

function toggleMasterBadges(element) {
    const container = element.nextElementSibling;
    const arrow = element.querySelector('.cat-arrow');
    if (container.style.display === "none") {
        container.style.display = "block";
        element.classList.add('open');
        arrow.style.transform = "rotate(180deg)";
    } else {
        container.style.display = "none";
        element.classList.remove('open');
        arrow.style.transform = "rotate(0deg)";
    }
}

/* ==========================================
   ÉCOUTEURS D'ÉVÉNEMENTS (Avec Bouclier Anti-Double)
   ========================================== */
if (!window.EVENTS_BOUND) {
    window.EVENTS_BOUND = true;
    console.log("🛡️ Initialisation des événements JS (Une seule fois).");

    // Filtre de recherche des tables
    document.addEventListener("DOMContentLoaded", () => {
        const inputRecherche = document.getElementById('rechercheTable');
        const messageVide = document.getElementById('noResultsMessage');
        const itemsTable = document.querySelectorAll('.nav-table-item');

        if (inputRecherche) {
            inputRecherche.addEventListener('input', function() {
                const filtre = this.value.toLowerCase().trim();
                let nbrResultats = 0;
                itemsTable.forEach(item => {
                    const nomTable = item.getAttribute('data-nom');
                    if (nomTable.includes(filtre)) {
                        item.style.display = 'flex'; 
                        nbrResultats++;
                    } else {
                        item.style.display = 'none'; 
                    }
                });
                if (nbrResultats === 0) {
                    messageVide.style.display = 'block';
                } else {
                    messageVide.style.display = 'none';
                }
            });
        }
    });

    // Bouton Toggle Sidebar
    document.addEventListener("DOMContentLoaded", () => {
        const toggleBtn = document.getElementById("toggleSidebar");
        const sidebar = document.getElementById("mainSidebar");

        if (toggleBtn && sidebar) {
            toggleBtn.addEventListener("click", (e) => {
                e.preventDefault(); 
                e.stopImmediatePropagation(); 
                
                sidebar.classList.toggle("sidebar-compact");
                setTimeout(() => {
                    window.dispatchEvent(new Event('resize'));
                }, 300);
            });
        }
    });

    // Export PDF
    document.addEventListener("DOMContentLoaded", () => {
        const btnExport = document.getElementById('btnExportPDF');
        if (btnExport) {
            btnExport.addEventListener('click', (e) => {
                e.stopImmediatePropagation();
                const element = document.querySelector('.panels-stack');
                const originalText = btnExport.innerHTML;
                btnExport.innerHTML = "Génération en cours...";
                btnExport.disabled = true; 
                
                const opt = {
                    margin: 10, 
                    filename: 'Export_Audit.pdf', 
                    image: { type: 'jpeg', quality: 0.98 },
                    html2canvas: { scale: 2, useCORS: true }, 
                    jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
                };

                html2pdf().set(opt).from(element).save()
                    .then(() => {
                        btnExport.innerHTML = originalText;
                        btnExport.disabled = false;
                    })
                    .catch((erreur) => {
                        console.error("Échec de la génération PDF :", erreur);
                        alert("Une erreur est survenue lors de la création du PDF.");       
                        btnExport.innerHTML = originalText;
                        btnExport.disabled = false;
                    });
            });
        }
    });

    // Formulaire Loader
    document.addEventListener("DOMContentLoaded", () => {
        const form    = document.querySelector('.db-form');
        const loader  = document.getElementById('loader-analyse');
        const container = document.querySelector('.form-container');

        if (form && loader) {
            form.addEventListener('submit', (e) => {
                e.preventDefault();
                e.stopImmediatePropagation();
                
                loader.style.display = 'flex';
                container.classList.add('loading-active');

                const btn = form.querySelector('.btn-submit');
                if (btn) {
                    btn.disabled  = true;
                    btn.innerText = "Connexion...";
                }
                requestAnimationFrame(() => {
                    requestAnimationFrame(() => {
                        form.submit();
                    });
                });
            });
        }
    });

    // Liste déroulante des moteurs
    document.addEventListener('DOMContentLoaded', function() {
        const selectMoteur = document.getElementById('type_bdd');
        const inputPort = document.getElementById('port');
        const inputSchema = document.getElementById('schema');

        function adapterFormulaire() {
            const containerRole = document.getElementById('container-role-oracle'); 

            if (selectMoteur.value === 'mariadb') {
                inputPort.value = '3306';
                inputSchema.disabled = true; 
                inputSchema.value = '';
                inputSchema.placeholder = 'Inutile pour MariaDB/MySQL';
                if (containerRole) containerRole.style.display = 'none'; // Ajout
                
            } else if (selectMoteur.value === 'oracle') {
                inputPort.value = '1521'; 
                inputSchema.disabled = true; 
                inputSchema.value = '';
                inputSchema.placeholder = 'Inutile (Schéma = Utilisateur)';
                
                // Si le login est déjà SYS, on réaffiche
                const loginVal = document.getElementById('login')?.value.toUpperCase();
                if (containerRole && loginVal === 'SYS') containerRole.style.display = 'block';
                
            } else { 
                inputPort.value = '5432';
                inputSchema.disabled = false; 
                inputSchema.placeholder = 'Valeur par défaut : public';
                if (containerRole) containerRole.style.display = 'none'; // Ajout
            }
        }

        if (selectMoteur) {
            selectMoteur.addEventListener('change', adapterFormulaire);
            // On lance la fonction une fois au chargement pour appliquer le bon état 
            // si l'utilisateur a déjà "oracle" ou "mariadb" mémorisé dans sa session
            adapterFormulaire();
        }
    });

    // Accordéons des logs admin
    document.addEventListener("DOMContentLoaded", () => {
        const adminZones = document.querySelectorAll('.sidebar-admin-zone');

        adminZones.forEach(zone => {
            const logsTitle = zone.querySelector('.sidebar-admin-title');
            const logsForm  = zone.querySelector('.sidebar-admin-form');

            if (logsTitle && logsForm) {
                logsTitle.style.cursor = 'pointer';
                let estOuvert = false;
                logsForm.style.display = 'none';
                logsTitle.style.opacity = '0.8'; 

                logsTitle.addEventListener('click', (e) => {
                    e.preventDefault(); 
                    e.stopImmediatePropagation(); 
                    
                    estOuvert = !estOuvert; 

                    if (estOuvert) {
                        logsForm.style.display = 'flex'; 
                        logsTitle.style.opacity = '1';  
                    } else {
                        logsForm.style.display = 'none'; 
                        logsTitle.style.opacity = '0.8'; 
                    }
                });
            }
        });
    });
}

/**
 * Alterne l'affichage du panneau latéral Off-Canvas.
 */
function toggleOffcanvas(open) {
    document.getElementById('offcanvas-panel').classList.toggle('open', open);
    document.getElementById('offcanvas-overlay').style.display = open ? 'block' : 'none';
}

function ouvrirPanneauDetails(userData) {
    // 1. Remplissage des champs via un dictionnaire (fini les répétitions de getElementById)
    const textMappings = {
        'oc-username': userData.utilisateur,
        'oc-status': userData.statut_compte,
        'oc-lastlogin': `Dernière co: ${userData.derniere_connexion || "Jamais"}`,
        'oc-systeme': userData.est_systeme === 'Y' ? 'Oui (Maintenu par Oracle)' : 'Non (Compte local/métier)',
        'oc-common': userData.est_commun === 'YES' ? 'Commun (Global)' : 'Local',
        'oc-created': userData.date_creation || "N/A",
        'oc-auth': userData.auth_type || "N/A",
        'oc-hash': userData.version_hash || "N/A",
        'oc-profil': userData.profil || "N/A",
        'oc-mdp-change': userData.date_changement_mdp || "N/A",
        'oc-expire': userData.date_expiration || "N/A",
        'oc-tb-def': userData.tablespace_defaut || "N/A",
        'oc-tb-temp': userData.tablespace_temp || "N/A",
        'oc-edition': userData.edition_active === 'Y' ? 'Oui' : 'Non'
    };

    Object.entries(textMappings).forEach(([id, text]) => {
        document.getElementById(id).innerText = text;
    });

    // 2. Gestion du statut (Mapping direct)
    const statusClasses = { 'OPEN': 'oc-status-open', 'LOCKED': 'oc-status-locked' };
    const targetClass = statusClasses[userData.statut_compte] || 'oc-status-expired';
    document.getElementById('oc-status').className = `oc-badge ${targetClass}`;

    // 3. Extraction et injection des rôles 
    const roles = userData.details?.[0]?.categories_droits?.['Rôles actifs']?.possedes_liste || [];
    
    document.getElementById('oc-roles-container').innerHTML = roles.length > 0 ? `<details class="oc-roles-dropdown" ${roles.length <= 15 ? 'open' : ''}>
            <summary class="oc-roles-summary">Rôles Actifs <span class="oc-roles-count">${roles.length}</span></summary>
            <ul class="oc-roles-list">
                ${roles.map(role => `<li>${role}</li>`).join('')}
            </ul>
           </details>`
        : `<p style="margin-bottom:20px;"><em>Aucun rôle attribué</em></p>`;

    // 4. Déclenchement de l'animation d'ouverture
    toggleOffcanvas(true);
}


function fermerPanneauDetails() {
    toggleOffcanvas(false);
}

document.addEventListener("DOMContentLoaded", function() {
    
    // --- GESTION DU MAINTIEN OUVERT DU PANNEAU SQL ---
    const panelOracleSql = document.getElementById('panel-oracle-sql');
    
    if (panelOracleSql && panelOracleSql.dataset.forceOpen === 'true') {
        // Optionnel : si tu as une fonction qui ferme tout par défaut, appelle-la ici.
        // Sinon, on cache manuellement les autres panneaux
        document.querySelectorAll('.content-panel').forEach(p => {
            p.style.display = 'none';
        });
        
        // On affiche notre panneau
        panelOracleSql.style.display = 'block';
    }
});

document.addEventListener("DOMContentLoaded", function() {
    
    const formSql = document.getElementById('sql-filter-form');
    
    if (formSql) {
        const fetchNouvellesDonnees = function() {
            const tableContainer = document.getElementById('conteneur-tableau-ajax');
            
            // Sécurité : si on ne trouve pas le conteneur, on s'arrête
            if (!tableContainer) return; 
            // On met un petit message d'attente (feedback visuel)
            tableContainer.innerHTML = '<div style="padding: 40px; text-align: center; color: #64748b;">Mise à jour des requêtes en cours...</div>';

            // On rassemble toutes les données du formulaire
            const formData = new FormData(formSql);

            // Appel AJAX vers notre nouvelle route PHP
            fetch('index.php?action=ajaxSql', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) throw new Error('Erreur réseau');
                return response.text();
            })
            .then(html => {
                // On injecte le nouveau tableau HTML renvoyé par PHP
                tableContainer.innerHTML = html;
            })
            .catch(error => {
                console.error("Erreur AJAX :", error);
                tableContainer.innerHTML = '<div class="droits-empty-msg" style="color:red;">Erreur de communication avec le serveur.</div>';
            });
        };

        // On écoute les changements sur tous les champs qui ont la classe 'ajax-trigger'
        const triggers = formSql.querySelectorAll('.ajax-trigger');
        triggers.forEach(trigger => {
            trigger.addEventListener('change', fetchNouvellesDonnees);
        });

        // On intercepte aussi la soumission classique
        formSql.addEventListener('submit', function(e) {
            e.preventDefault(); 
            fetchNouvellesDonnees();
        });
    }
});

// --- EFFET VISUEL : CHANGEMENT DE SCHÉMA ---
document.addEventListener("DOMContentLoaded", () => {
    const selectSchema = document.getElementById('nouveau_schema');
    const formSchema = document.getElementById('form-schema-switcher');
    const zoneResultats = document.querySelector('.panels-stack');

    if (selectSchema && formSchema && zoneResultats) {
        selectSchema.addEventListener('change', () => {
            
            // 1. On floute toute la zone des résultats
            zoneResultats.style.transition = 'all 0.3s ease';
            zoneResultats.style.filter = 'blur(4px) grayscale(20%)';
            zoneResultats.style.opacity = '0.5';
            zoneResultats.style.pointerEvents = 'none'; 
            
            const loaderBadge = document.createElement('div');
            loaderBadge.innerHTML = 'Chargement du schéma en cours...';
            loaderBadge.style.cssText = 'position: fixed; top: 50%; left: 62%; transform: translate(-50%, -50%); background: #2563eb; color: white; padding: 15px 30px; border-radius: 8px; font-weight: 500; font-size: 1.1rem; z-index: 9999; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); transition: opacity 0.3s ease;';
            document.body.appendChild(loaderBadge);
            
            // 3. On met le curseur de la souris en mode "attente"
            document.body.style.cursor = 'wait';
            selectSchema.style.cursor = 'wait';

            // 4. On soumet le formulaire
            requestAnimationFrame(() => {
                formSchema.submit();
            });
        });
    }
});


