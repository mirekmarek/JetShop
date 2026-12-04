<?php
/**
 * @copyright Copyright (c) Miroslav Marek <mirek.marek@web-jet.cz>
 * @license EUPL 1.2  https://eupl.eu/1.2/en/
 * @author Miroslav Marek <mirek.marek@web-jet.cz>
 */
namespace JetApplicationModule\EShop\Analytics\Service\GA4;



use Jet\Config_Definition;
use Jet\Form_Definition;
use Jet\Form_Definition_Interface;
use Jet\Form_Definition_Trait;
use Jet\Form_Field;
use JetApplication\EShopConfig_ModuleConfig_PerShop;
use Jet\Config;

#[Config_Definition(
	name: 'GA4'
)]
class Config_PerShop extends EShopConfig_ModuleConfig_PerShop implements Form_Definition_Interface {
	use Form_Definition_Trait;
	
	#[Config_Definition(
		type: Config::TYPE_STRING,
	)]
	#[Form_Definition(
		type: Form_Field::TYPE_INPUT,
		label: 'Google ID: ',
	)]
	protected string $google_id = '';
	
	#[Config_Definition(
		type: Config::TYPE_STRING,
	)]
	#[Form_Definition(
		type: Form_Field::TYPE_INPUT,
		label: 'API key: ',
	)]
	protected string $API_key = '';


	#[Config_Definition(
		type: Config::TYPE_BOOL
	)]
	#[Form_Definition(
		type: Form_Field::TYPE_CHECKBOX,
		label: 'Native mode'
	)]
	protected bool $native_mode = true;

	public function getGoogleId(): string
	{
		return $this->google_id;
	}
	
	public function setGoogleId( string $google_id ): void
	{
		$this->google_id = $google_id;
	}
	
	public function getNativeMode(): bool
	{
		return $this->native_mode;
	}
	
	public function setNativeMode( bool $native_mode ): void
	{
		$this->native_mode = $native_mode;
	}
	
	public function getAPIKey(): string
	{
		return $this->API_key;
	}
	
	public function setAPIKey( string $API_key ): void
	{
		$this->API_key = $API_key;
	}
	
	
	
	
}