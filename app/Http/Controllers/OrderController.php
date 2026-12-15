<?php

namespace App\Http\Controllers;

use App\Models\Panier;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    /**
     * SC04 - Consultation du panier
     * et calcul du montant total.
     */
    public function showCart(Request $request)
    {
        // Recuperer le panier du client connecte.
        $panier = Panier::where(
            'client_id',
            $request->user()->id
        )->with('lignes.produit')->firstOrFail();

        // Initialiser le montant total.
        $total = 0;

        // Calculer le prix total des produits.
        foreach ($panier->lignes as $ligne) {
            $total += $ligne->produit->prix
                      * $ligne->quantite;
        }

        // Retourner le panier et son montant total.
        return response()->json([
            'panier' => $panier,
            'total' => $total
        ]);
    }
}
