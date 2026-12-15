<?php

namespace App\Http\Controllers;

use App\Models\Produit;
use App\Models\Categorie;
use Illuminate\Http\Request;

/**
 * Controleur principal de gestion des produits du catalogue e-commerce.
 * Relie aux scenarios de sequence SC01, SC02, SC03 et SC05.
 */
class ProductController extends Controller
{
    /**
     * SC01 - Creation de produit :
     * Valide les donnees saisies par l'administrateur et enregistre le produit.
     *
     * @param Request $request Donnees du formulaire (nom, description, prix, stock, categorie_id)
     * @return \Illuminate\Http\RedirectResponse Redirection vers la liste des produits
     */
    public function store(Request $request)
    {
        // Verification des contraintes metier et de l'existence de la categorie
        $validated = $request->validate([
            'nom' => 'required|string|max:255',
            'description' => 'nullable|string',
            'prix' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'categorie_id' => 'required|exists:categories,id',
        ]);

        // Insertion du nouveau produit en base de donnees (etape INSERT INTO produits du SC01)
        Produit::create($validated);

        // Retour vers le catalogue avec message de confirmation
        return redirect()->route('products.index')
            ->with('success', 'Produit ajoute avec succes.');
    }

    /**
     * SC02 - Modification de produit :
     * Recherche un produit existant par son identifiant et met a jour ses informations.
     *
     * @param Request $request Nouvelles valeurs du produit
     * @param int $id Identifiant unique du produit
     * @return \Illuminate\Http\RedirectResponse Redirection vers la liste des produits
     */
    public function update(Request $request, int $id)
    {
        // Recherche du produit en base ou erreur 404 s'il n'existe pas
        $produit = Produit::findOrFail($id);

        // Validation des champs modifies
        $validated = $request->validate([
            'nom' => 'required|string|max:255',
            'description' => 'nullable|string',
            'prix' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'categorie_id' => 'required|exists:categories,id',
        ]);

        // Mise a jour en base de donnees (etape UPDATE produits du SC02)
        $produit->update($validated);

        // Retour vers le catalogue avec message de confirmation
        return redirect()->route('products.index')
            ->with('success', 'Produit mis a jour avec succes.');
    }
}
