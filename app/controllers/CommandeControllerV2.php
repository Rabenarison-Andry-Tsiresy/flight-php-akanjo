<?php

namespace app\controllers;

use App\Helpers\Auth;
use App\Models\Order;
use app\api\v2\CommandePresenterV2;
use app\api\v2\ReponseV2;
use app\models\CommandeModel;
use flight\Engine;
use Throwable;

class CommandeControllerV2
{
    protected Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public function index(): void
    {
        if (!$this->autoriserConsultation()) {
            return;
        }

        $query = $this->app->request()->query;
        $erreurs = [];
        $page = $this->entierPositif($query['page'] ?? '1');
        $limite = $this->entierPositif($query['limite'] ?? '20', 100);
        $statut = $query['statut'] ?? null;

        if ($page === null) {
            $erreurs['page'] = 'La page doit être un entier supérieur ou égal à 1.';
        }
        if ($limite === null) {
            $erreurs['limite'] = 'La limite doit être un entier entre 1 et 100.';
        }
        if ($statut !== null
            && (!is_string($statut) || !in_array($statut, Order::STATUSES, true))
        ) {
            $erreurs['statut'] = 'Le statut fourni n’est pas reconnu.';
        }
        if ($erreurs !== []) {
            ReponseV2::erreur('validation_error', 'Les paramètres sont invalides.', 400, $erreurs);
            return;
        }

        try {
            $resultat = Order::paginate($page, $limite, $statut);
        } catch (Throwable $exception) {
            error_log('[API v2] ' . $exception->getMessage());
            ReponseV2::erreur('internal_error', 'Une erreur interne est survenue.', 500);
            return;
        }

        ReponseV2::succes(
            CommandePresenterV2::presentCollection($resultat['items']),
            [
                'pagination' => [
                    'page' => $page,
                    'limite' => $limite,
                    'total' => $resultat['total'],
                    'pages' => $resultat['pages'],
                    'has_previous_page' => $page > 1,
                    'has_next_page' => $page < $resultat['pages'],
                ],
            ]
        );
    }

    public function show(string $id): void
    {
        if (!$this->autoriserConsultation()) {
            return;
        }

        try {
            $commande = CommandeModel::trouver((int) $id);
        } catch (Throwable $exception) {
            error_log('[API v2] ' . $exception->getMessage());
            ReponseV2::erreur('internal_error', 'Une erreur interne est survenue.', 500);
            return;
        }

        if ($commande === null) {
            ReponseV2::erreur('not_found', 'Commande introuvable.', 404);
            return;
        }

        ReponseV2::succes(CommandePresenterV2::present($commande));
    }

    private function autoriserConsultation(): bool
    {
        $utilisateur = Auth::user();
        if ($utilisateur === null) {
            ReponseV2::erreur('unauthenticated', 'Authentification requise.', 401);
            return false;
        }
        if (!in_array($utilisateur['role'], ['vendeur', 'administrateur'], true)) {
            ReponseV2::erreur('forbidden', 'Accès réservé aux vendeurs et administrateurs.', 403);
            return false;
        }

        return true;
    }

    private function entierPositif($valeur, ?int $maximum = null): ?int
    {
        if (!is_string($valeur) && !is_int($valeur)) {
            return null;
        }

        $valeur = (string) $valeur;
        if (preg_match('/\A[1-9][0-9]*\z/', $valeur) !== 1) {
            return null;
        }

        $options = ['min_range' => 1];
        if ($maximum !== null) {
            $options['max_range'] = $maximum;
        }
        $entier = filter_var($valeur, FILTER_VALIDATE_INT, ['options' => $options]);

        return $entier === false ? null : $entier;
    }
}
