<?php

namespace App\Http\Controllers;

use App\Models\Panier;
use App\Models\Produit;
use App\Models\Commande;
use App\Models\LigneCommande;
use App\Models\Paiement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    /**
     * SC04 - Consultation du panier
     * et calcul du montant total.
     */
    public function showCart(Request $request)
    {
        abort_unless($request->user(), 401);

        $panier = Panier::where(
            'client_id',
            $request->user()->id
        )->with('lignes.produit')->firstOrFail();

        $total = 0;

        foreach ($panier->lignes as $ligne) {
            $total += $ligne->produit->prix
                      * $ligne->quantite;
        }

        return response()->json([
            'panier' => $panier,
            'total' => $total
        ]);
    }

    /**
     * SC04 - Passation de commande et paiement.
     * Verifie le stock, cree la commande,
     * enregistre le paiement et vide le panier.
     */
    public function checkout(Request $request)
    {
        abort_unless($request->user(), 401);

        // Valider le mode de paiement.
        $validated = $request->validate([
            'mode_paiement' => 'required|in:carte,paypal'
        ]);

        return DB::transaction(function () use (
            $request, $validated
        ) {
            // Recuperer et verrouiller le panier.
            $panier = Panier::where(
                'client_id',
                $request->user()->id
            )->lockForUpdate()->firstOrFail();

            $lignes = $panier->lignes()
                ->lockForUpdate()->get();

            // Verifier que le panier contient des produits.
            if ($lignes->isEmpty()) {
                return response()->json([
                    'message' => 'Le panier est vide.'
                ], 422);
            }

            $totalCentimes = 0;
            $articles = [];

            // Verifier le stock et calculer le total.
            foreach ($lignes as $ligne) {
                $produit = Produit::lockForUpdate()
                    ->findOrFail($ligne->produit_id);

                $id = $produit->getKey();

                if (!isset($articles[$id])) {
                    $articles[$id] = [
                        'produit' => $produit,
                        'quantite' => 0
                    ];
                }

                $articles[$id]['quantite'] +=
                    $ligne->quantite;

                if ($ligne->quantite <= 0 ||
                    $produit->stock <
                    $articles[$id]['quantite']) {

                    return response()->json([
                        'message' => 'Quantite invalide ou stock insuffisant.',
                        'produit' => $produit->nom
                    ], 422);
                }

                $totalCentimes +=
                    (int) round($produit->prix * 100)
                    * $ligne->quantite;
            }

            $total = $totalCentimes / 100;

            // Creer la commande en attente.
            $commande = Commande::create([
                'client_id' => $request->user()->id,
                'dateCommande' => now(),
                'montantTotal' => $total,
                'statut' => 'en_attente'
            ]);

            // Enregistrer les lignes de commande.
            foreach ($articles as $article) {
                LigneCommande::create([
                    'commande_id' => $commande->getKey(),
                    'produit_id' => $article['produit']->getKey(),
                    'quantite' => $article['quantite'],
                    'prix_unitaire' => $article['produit']->prix
                ]);
            }

            // Simulation de paiement, uniquement en test.
            $paiementAccepte = $this->simulerPaiement();

            Paiement::create([
                'commande_id' => $commande->getKey(),
                'montant' => $total,
                'mode_paiement' => $validated['mode_paiement'],
                'datePaiement' => now(),
                'statut' => $paiementAccepte
                    ? 'accepte_simule'
                    : 'refuse_simule'
            ]);

            // Annuler la commande si le paiement est refuse.
            if (!$paiementAccepte) {
                $commande->update([
                    'statut' => 'annulee'
                ]);

                return response()->json([
                    'message' => 'Paiement simule refuse.'
                ], 422);
            }

            // Diminuer le stock apres acceptation simulee.
            foreach ($articles as $article) {
                $article['produit']->decrement(
                    'stock',
                    $article['quantite']
                );
            }

            // Vider le panier et confirmer la commande.
            $panier->lignes()->delete();

            $commande->update([
                'statut' => 'confirmee_simulee'
            ]);

            return response()->json([
                'message' => 'Commande confirmee en simulation.',
                'commande' => $commande,
                'total' => $total
            ], 201);
        });
    }

    /**
     * Simule un paiement sans transaction bancaire.
     * Ne doit jamais etre utilise en production.
     */
    private function simulerPaiement(): bool
    {
        abort_unless(
            app()->environment('local', 'testing'),
            503,
            'Paiement reel non implemente.'
        );

        return (bool) config(
            'services.paiement.simulation_acceptee',
            false
        );
    }
}
