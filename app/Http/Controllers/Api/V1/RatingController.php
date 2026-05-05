<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Rating;
use App\Models\User;
use App\Traits\ResponseFormat;
use Illuminate\Http\Request;

class RatingController extends Controller
{
    use ResponseFormat;

    /**
     * Lister les notes d'une commande
     */
    public function index(Order $order, Request $request)
    {
        $user = $request->user();

        if ($order->client_id !== $user->id && $order->driver_id !== $user->id && !$user->hasRole('admin')) {
            return $this->ResponseForbidden('Vous n\'êtes pas autorisé à voir ces notes');
        }

        $ratings = $order->ratings()
            ->with(['rater', 'rated'])
            ->orderBy('created_at', 'desc')
            ->get();

        return $this->ResponseOk('Notes de la commande', $ratings);
    }

    /**
     * Noter une livraison
     */
    public function store(Order $order, Request $request)
    {
        $user = $request->user();

        if ($order->status !== 'delivered') {
            return $this->ResponseERROR('Vous ne pouvez noter qu\'une commande livrée');
        }

        // Déterminer qui note qui
        if ($order->client_id === $user->id) {
            $raterType = 'client';
            $ratedType = 'driver';
            $ratedId = $order->driver_id;
        } elseif ($order->driver_id === $user->id) {
            $raterType = 'driver';
            $ratedType = 'client';
            $ratedId = $order->client_id;
        } else {
            return $this->ResponseForbidden('Vous n\'êtes pas concerné par cette commande');
        }

        // Vérifier si une note existe déjà
        $existingRating = Rating::where('order_id', $order->id)
            ->where('rater_id', $user->id)
            ->where('rated_id', $ratedId)
            ->first();

        if ($existingRating) {
            return $this->ResponseERROR('Vous avez déjà noté cette livraison');
        }

        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'punctuality' => 'nullable|integer|min:1|max:5',
            'professionalism' => 'nullable|integer|min:1|max:5',
            'communication' => 'nullable|integer|min:1|max:5',
            'comment' => 'nullable|string|max:500'
        ]);

        $rating = Rating::create([
            'order_id' => $order->id,
            'rater_id' => $user->id,
            'rated_id' => $ratedId,
            'rater_type' => $raterType,
            'rated_type' => $ratedType,
            'rating' => $validated['rating'],
            'punctuality' => $validated['punctuality'] ?? $validated['rating'],
            'professionalism' => $validated['professionalism'] ?? $validated['rating'],
            'communication' => $validated['communication'] ?? $validated['rating'],
            'comment' => $validated['comment'] ?? null
        ]);

        // Mettre à jour la note moyenne de l'utilisateur noté
        $this->updateUserAverageRating($ratedId, $ratedType);

        return $this->ResponseCreated('Merci pour votre évaluation', $rating);
    }

    /**
     * Modifier une note
     */
    public function update(Rating $rating, Request $request)
    {
        $user = $request->user();

        if ($rating->rater_id !== $user->id) {
            return $this->ResponseForbidden('Vous n\'êtes pas l\'auteur de cette note');
        }

        if (!$rating->isEditable()) {
            return $this->ResponseERROR('Vous ne pouvez plus modifier cette note (délai de 24h dépassé)');
        }

        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'punctuality' => 'nullable|integer|min:1|max:5',
            'professionalism' => 'nullable|integer|min:1|max:5',
            'communication' => 'nullable|integer|min:1|max:5',
            'comment' => 'nullable|string|max:500'
        ]);

        $rating->update([
            'rating' => $validated['rating'],
            'punctuality' => $validated['punctuality'] ?? $validated['rating'],
            'professionalism' => $validated['professionalism'] ?? $validated['rating'],
            'communication' => $validated['communication'] ?? $validated['rating'],
            'comment' => $validated['comment'] ?? $rating->comment
        ]);

        $this->updateUserAverageRating($rating->rated_id, $rating->rated_type);

        return $this->ResponseOk('Note modifiée avec succès', $rating);
    }

    /**
     * Répondre à une note reçue
     */
    public function respond(Rating $rating, Request $request)
    {
        $user = $request->user();

        if ($rating->rated_id !== $user->id) {
            return $this->ResponseForbidden('Vous ne pouvez répondre qu\'aux notes vous concernant');
        }

        $validated = $request->validate([
            'response' => 'required|string|max:500'
        ]);

        $rating->addResponse($validated['response']);

        return $this->ResponseOk('Réponse ajoutée avec succès', $rating);
    }

    /**
     * Mettre à jour la note moyenne d'un utilisateur
     */
    private function updateUserAverageRating($userId, $userType)
    {
        $user = User::find($userId);
        if (!$user) return;

        $average = Rating::where('rated_id', $userId)
            ->where('rated_type', $userType)
            ->avg('rating');

        $user->rating = round($average, 1);
        $user->save();
    }
}
