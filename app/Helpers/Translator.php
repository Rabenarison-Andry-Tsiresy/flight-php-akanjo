<?php

namespace app\Helpers;

class Translator
{
	private const MESSAGES = [
		'fr' => [
			'announcement' => 'Une sélection pensée pour mieux choisir, et mieux porter.',
			'discover_shop' => 'Découvrir la boutique',
			'nav_label' => 'Navigation principale',
			'home' => 'Accueil',
			'shop' => 'La boutique',
			'categories' => 'Catégories',
			'commitments' => 'Nos engagements',
			'brand_tagline' => 'La mode à votre façon',
			'my_account' => 'Mon compte',
			'open_cart' => 'Ouvrir mon panier',
			'cart' => 'Panier',
			'management' => 'Gestion',
			'audit' => 'Journal',
			'trash' => 'Corbeille',
			'logout' => 'Quitter',
			'login' => 'Se connecter',
			'register' => 'Créer un compte',
			'profile_eyebrow' => 'Mon espace',
			'profile_title' => 'Mon profil',
			'profile_intro' => 'Consultez et mettez à jour vos informations personnelles.',
			'account_details' => 'Informations du compte',
			'email' => 'Adresse e-mail',
			'email_active_notice' => 'L’adresse e-mail actuelle reste active jusqu’à la confirmation de la nouvelle adresse.',
			'pending_email' => 'En attente de confirmation :',
			'role' => 'Rôle',
			'member_since' => 'Membre depuis',
			'name' => 'Nom complet',
			'save_profile' => 'Enregistrer les modifications',
			'preferences_title' => 'Préférences',
			'preferences_intro' => 'Ces paramètres sont enregistrés sur votre compte et vous suivent sur vos appareils.',
			'language' => 'Langue',
			'french' => 'Français',
			'english' => 'Anglais',
			'notifications' => 'Activer les notifications',
			'save_preferences' => 'Enregistrer les préférences',
			'back_home' => 'Retour à l’accueil',
		],
		'en' => [
			'announcement' => 'A selection designed to help you choose and wear better.',
			'discover_shop' => 'Explore the shop',
			'nav_label' => 'Main navigation',
			'home' => 'Home',
			'shop' => 'Shop',
			'categories' => 'Categories',
			'commitments' => 'Our commitments',
			'brand_tagline' => 'Fashion your way',
			'my_account' => 'My account',
			'open_cart' => 'Open my cart',
			'cart' => 'Cart',
			'management' => 'Management',
			'audit' => 'Audit log',
			'trash' => 'Trash',
			'logout' => 'Sign out',
			'login' => 'Sign in',
			'register' => 'Create an account',
			'profile_eyebrow' => 'My space',
			'profile_title' => 'My profile',
			'profile_intro' => 'View and update your personal information.',
			'account_details' => 'Account information',
			'email' => 'Email address',
			'email_active_notice' => 'Your current email address stays active until the new address is confirmed.',
			'pending_email' => 'Awaiting confirmation:',
			'role' => 'Role',
			'member_since' => 'Member since',
			'name' => 'Full name',
			'save_profile' => 'Save changes',
			'preferences_title' => 'Preferences',
			'preferences_intro' => 'These settings are saved to your account and follow you across devices.',
			'language' => 'Language',
			'french' => 'French',
			'english' => 'English',
			'notifications' => 'Enable notifications',
			'save_preferences' => 'Save preferences',
			'back_home' => 'Back to home',
		],
	];

	public static function currentLanguage(): string
	{
		$language = $_SESSION['preferences']['language'] ?? 'fr';
		return is_string($language) && in_array($language, ['fr', 'en'], true) ? $language : 'fr';
	}

	public static function translate(string $key): string
	{
		$language = self::currentLanguage();
		return self::MESSAGES[$language][$key] ?? self::MESSAGES['fr'][$key] ?? $key;
	}
}
