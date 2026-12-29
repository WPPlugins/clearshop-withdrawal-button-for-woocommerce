<?php
/**
 * Button wording taken from the official language versions of Directive (EU) 2023/2673, Article 11a.
 *
 * @package ClearShop
 */

defined( 'ABSPATH' ) || exit;

/** Official labels by language. */
class CSEUC_Labels {

	const OFFICIAL = array(
		'en' => array( 'Withdraw from contract here', 'Confirm withdrawal' ),
		'de' => array( 'Vertrag widerrufen', 'Widerruf bestätigen' ),
		'fr' => array( 'Renoncer au contrat ici', 'Confirmer la rétractation' ),
		'es' => array( 'Desistir del contrato aquí', 'Confirmar desistimiento' ),
		'it' => array( 'Recedere dal contratto qui', 'Conferma recesso' ),
		'nl' => array( 'Hier de overeenkomst herroepen', 'Herroeping bevestigen' ),
		'pl' => array( 'Odstąp od umowy tutaj', 'Potwierdź odstąpienie od umowy' ),
		'pt' => array( 'Retrate-se do contrato aqui', 'Confirmar retratação' ),
		'sv' => array( 'Ångra avtalet här', 'Bekräfta frånträde' ),
		'da' => array( 'Fortryd aftale', 'Bekræft fortrydelse' ),
		'fi' => array( 'Peruuta sopimus tästä', 'Vahvista peruuttaminen' ),
		'cs' => array( 'Zde odstoupit od smlouvy', 'Potvrdit odstoupení od smlouvy' ),
		'sk' => array( 'Odstúpiť od zmluvy tu', 'Potvrdiť odstúpenie od zmluvy' ),
		'sl' => array( 'Kliknite tukaj za odstop od pogodbe', 'Potrdi odstop od pogodbe' ),
		'hu' => array( 'Elállás a szerződéstől', 'Elállás megerősítése' ),
		'ro' => array( 'Retrageți-vă din contract aici', 'Confirmați retragerea' ),
		'bg' => array( 'Откажете се от договора тук', 'Потвърждавам отказа' ),
		'el' => array( 'Πατήστε εδώ για υπαναχώρηση', 'Επιβεβαίωση υπαναχώρησης' ),
		'hr' => array( 'Odustati od ugovora', 'Potvrditi odustajanje' ),
		'et' => array( 'Taganen lepingust', 'Kinnitan taganemise' ),
		'lv' => array( 'Atteikties no līguma', 'Apstiprināt atteikumu' ),
		'lt' => array( 'Atsisakyti sutarties čia', 'Patvirtinti sutarties atsisakymą' ),
		'ga' => array( 'Tarraing siar ón gconradh anseo', 'Dearbhaigh an tarraingt siar' ),
		'mt' => array( 'Irtira mill-kuntratt hawnhekk', 'Ikkonferma r-reċess' ),
	);

	/** Two-letter language of the current page. */
	public static function language() {
		return strtolower( substr( determine_locale(), 0, 2 ) );
	}

	/** Label of the withdrawal link. */
	public static function open() {
		$own = trim( (string) CSEUC_Options::get( 'label_open' ) );
		$set = self::OFFICIAL[ self::language() ] ?? self::OFFICIAL['en'];
		return apply_filters( 'cseuc_label_open', '' !== $own ? $own : $set[0] );
	}

	/** Label of the final button. */
	public static function confirm() {
		$own = trim( (string) CSEUC_Options::get( 'label_confirm' ) );
		$set = self::OFFICIAL[ self::language() ] ?? self::OFFICIAL['en'];
		return apply_filters( 'cseuc_label_confirm', '' !== $own ? $own : $set[1] );
	}
}
