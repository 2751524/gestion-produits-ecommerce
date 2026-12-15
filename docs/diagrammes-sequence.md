// SC01 - Creation de produit
sequenceDiagram
    actor Admin as Administrateur
    participant UI as Vue Creation Produit
    participant Ctrl as ProductController
    participant Model as Produit & Categorie
    participant DB as Base de donnees

    Admin->>UI: Remplit et soumet le formulaire de creation
    UI->>Ctrl: store(request)
    Ctrl->>Model: Valide les champs et verifie categorie_id
    Model->>DB: INSERT INTO produits
    DB-->>Model: Produit cree
    Model-->>Ctrl: Instance Produit
    Ctrl-->>UI: Redirection avec message de succes

// SC02 - Modification de produit
sequenceDiagram
    actor Admin as Administrateur
    participant UI as Vue Edition Produit
    participant Ctrl as ProductController
    participant Model as Produit
    participant DB as Base de donnees

    Admin->>UI: Modifie les donnees et soumet le formulaire
    UI->>Ctrl: update(request, id)
    Ctrl->>Model: findOrFail(id) et valide les champs
    Model->>DB: UPDATE produits
    DB-->>Model: Produit mis a jour
    Model-->>Ctrl: Confirmation
    Ctrl-->>UI: Redirection vers la liste des produits

// SC03 - Recherche et filtrage
sequenceDiagram
    actor User as Utilisateur / Client
    participant UI as Catalogue Produits
    participant Ctrl as ProductController
    participant Model as Produit & Categorie
    participant DB as Base de donnees

    User->>UI: Saisit un mot-cle ou choisit une categorie
    UI->>Ctrl: index(request)
    Ctrl->>Model: Filtre par nom/description et categorie_id
    Model->>DB: SELECT produits filtres
    DB-->>Model: Liste de produits
    Model-->>Ctrl: Resultats + categories
    Ctrl-->>UI: Affiche le catalogue filtre

// SC04 - Passation de commande et paiement
sequenceDiagram
    actor Client as Client
    participant UI as Panier & Commande
    participant Ctrl as OrderController
    participant Model as Panier, LignePanier, Commande & Paiement
    participant DB as Base de donnees

    Client->>UI: Valide le panier et choisit le mode de paiement
    UI->>Ctrl: checkout(request)
    Ctrl->>Model: Calcule le total et cree Commande + Paiement
    Model->>DB: INSERT commandes, lignes_commande et paiements / Vide Panier
    DB-->>Model: Commande et paiement confirmes
    Model-->>Ctrl: Confirmation
    Ctrl-->>UI: Affiche la confirmation de commande

// SC05 - Suppression de produit
sequenceDiagram
    actor Admin as Administrateur
    participant UI as Liste Produits
    participant Ctrl as ProductController
    participant Model as Produit
    participant DB as Base de donnees

    Admin->>UI: Clique sur supprimer un produit
    UI->>Ctrl: destroy(id)
    Ctrl->>Model: findOrFail(id)
    Model->>DB: DELETE FROM produits
    DB-->>Model: Suppression confirmee
    Model-->>Ctrl: Confirmation
    Ctrl-->>UI: Redirection avec message de confirmation
