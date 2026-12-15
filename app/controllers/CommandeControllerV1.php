<?php

namespace app\controllers;

use app\api\Reponse;
use app\api\v1\CommandePresenterV1;
use app\models\CommandeModel;
use DomainException;
use flight\Engine;
use Throwable;

class CommandeControllerV1
{
    protected Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public function index(): void
    {
        try {
            Reponse::ok(CommandePresenterV1::presentCollection(CommandeModel::lister()));
        } catch (Throwable $exception) {
            $this->repondreErreurInterne($exception);
        }
    }

    public function show(string $id): void
    {
        try {
            $commande = CommandeModel::trouver((int) $id);
        } catch (Throwable $exception) {
            $this->repondreErreurInterne($exception);
            return;
        }

        if ($commande === null) {
            Reponse::introuvable();
            return;
        }

        Reponse::ok(CommandePresenterV1::present($commande));
    }

    public function create(): void
    {
        $data = $this->lireCorps();
        $erreurs = CommandeModel::valider($data, true);
        if ($erreurs !== []) {
            Reponse::erreur('Données invalides.', 400, $erreurs);
            return;
        }

        try {
            $id = CommandeModel::creer($data);
            $commande = CommandeModel::trouver($id);
        } catch (DomainException $exception) {
            Reponse::erreur($exception->getMessage(), 400);
            return;
        } catch (Throwable $exception) {
            $this->repondreErreurInterne($exception);
            return;
        }

        Reponse::cree(CommandePresenterV1::present($commande), '/api/v1/commandes/' . $id);
    }

    public function update(string $id): void
    {
        $orderId = (int) $id;

        try {
            if (CommandeModel::trouver($orderId) === null) {
                Reponse::introuvable();
                return;
            }
        } catch (Throwable $exception) {
            $this->repondreErreurInterne($exception);
            return;
        }

        $data = $this->lireCorps();
        $erreurs = CommandeModel::valider($data, false);
        if ($erreurs !== []) {
            Reponse::erreur('Données invalides.', 400, $erreurs);
            return;
        }

        try {
            $commande = CommandeModel::modifier($orderId, $data);
        } catch (DomainException $exception) {
            Reponse::erreur($exception->getMessage(), 400);
            return;
        } catch (Throwable $exception) {
            $this->repondreErreurInterne($exception);
            return;
        }

        if ($commande === null) {
            Reponse::introuvable();
            return;
        }

        Reponse::ok(CommandePresenterV1::present($commande));
    }

    public function destroy(string $id): void
    {
        try {
            if (!CommandeModel::supprimer((int) $id)) {
                Reponse::introuvable();
                return;
            }
        } catch (DomainException $exception) {
            Reponse::erreur($exception->getMessage(), 400);
            return;
        } catch (Throwable $exception) {
            $this->repondreErreurInterne($exception);
            return;
        }

        Reponse::sansContenu();
    }

    private function lireCorps(): array
    {
        $brut = file_get_contents('php://input');
        if (!is_string($brut) || trim($brut) === '') {
            return is_array($_POST) ? $_POST : [];
        }

        $decode = json_decode($brut, true);
        if (is_array($decode)) {
            return $decode;
        }

        $formulaire = [];
        parse_str($brut, $formulaire);
        return is_array($formulaire) ? $formulaire : [];
    }

    private function repondreErreurInterne(Throwable $exception): void
    {
        error_log('[API v1] ' . $exception->getMessage());
        Reponse::erreurInterne();
    }
}
