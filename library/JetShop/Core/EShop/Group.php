<?php
/**
 * @copyright Copyright (c) Miroslav Marek <mirek.marek@web-jet.cz>
 * @license EUPL 1.2  https://eupl.eu/1.2/en/
 * @author Miroslav Marek <mirek.marek@web-jet.cz>
 */
namespace JetShop;

use Jet\BaseObject;
use Jet\Form_Definition;
use Jet\Form_Definition_Interface;
use Jet\Form_Definition_Trait;
use Jet\Form_Field;
use JetApplication\EShop;
use JetApplication\EShopConfig;
use JetApplication\EShops;


abstract class Core_EShop_Group extends BaseObject implements Form_Definition_Interface {
	
	use Form_Definition_Trait;
	
	#[Form_Definition(
		type: Form_Field::TYPE_INPUT,
		is_required: true,
		label: 'Internal code: ',
	)]
	protected string $code;
	
	#[Form_Definition(
		type: Form_Field::TYPE_INPUT,
		is_required: true,
		label: 'Internal name: ',
	)]
	protected string $name;
	
	#[Form_Definition(
		type: Form_Field::TYPE_COLOR,
		is_required: false,
		label: 'Tag background color: ',
	)]
	protected string $tag_background_color = '';
	
	#[Form_Definition(
		type: Form_Field::TYPE_CHECKBOX,
		label: 'Is B2C',
	)]
	protected bool $is_b2c;
	
	#[Form_Definition(
		type: Form_Field::TYPE_CHECKBOX,
		label: 'Is B2B',
	)]
	protected bool $is_b2b;
	
	#[Form_Definition(
		type: Form_Field::TYPE_CHECKBOX,
		label: 'Is Marketplace',
	)]
	protected bool $is_marketplace;
	
	protected static ?array $list = null;
	
	public function __construct( ?array $data=null )
	{
		if($data) {
			$this->code = $data['code']??'';
			$this->name = $data['name']??'';
			$this->tag_background_color = $data['tag_background_color']??'';
			
			$this->is_b2c = $data['is_b2c']??false;
			$this->is_b2b = $data['is_b2b']??false;
			$this->is_marketplace = $data['is_marketplace']??false;
		}
	}
	
	public static function get( string $code ) : ?static
	{
		return static::getList()[$code]??null;
	}
	
	/**
	 * @return array<string,static>
	 */
	public static function getList() : array
	{
		if(static::$list===null) {
			static::$list = [];
			
			$groups = require EShopConfig::getRootDir() . 'groups.php';
			
			foreach($groups as $g) {
				$group = new static( $g );
				static::$list[$group->getCode()] = $group;
			}
		}
		
		
		return static::$list;
	}
	
	/**
	 * @return array<string,string>
	 */
	public static function getScope() : array
	{
		$scope = [
			'' => ''
		];
		
		foreach(static::getList() as $g) {
			$scope[$g->getCode()] = $g->getName();
		}
		
		return $scope;
	}
	
	
	public function getCode(): string
	{
		return $this->code;
	}
	
	public function setCode( string $code ): void
	{
		$this->code = $code;
	}
	

	
	public function getName(): string
	{
		return $this->name;
	}
	
	public function setName( string $name ): void
	{
		$this->name = $name;
	}
	
	public function getTagBackgroundColor(): string
	{
		return $this->tag_background_color;
	}
	
	public function setTagBackgroundColor( string $tag_background_color ): void
	{
		$this->tag_background_color = $tag_background_color;
	}
	
	public function getIsB2c(): bool
	{
		return $this->is_b2c;
	}
	
	public function setIsB2c( bool $is_b2c ): void
	{
		$this->is_b2c = $is_b2c;
	}
	
	public function getIsB2b(): bool
	{
		return $this->is_b2b;
	}
	
	public function setIsB2b( bool $is_b2b ): void
	{
		$this->is_b2b = $is_b2b;
	}
	
	public function getIsMarketplace(): bool
	{
		return $this->is_marketplace;
	}
	
	public function setIsMarketplace( bool $is_marketplace ): void
	{
		$this->is_marketplace = $is_marketplace;
	}
	
	
	/**
	 * @return array<string,EShop>
	 */
	public function getEShops() : array
	{
		$eshops = [];
		
		foreach( EShops::getList() as $eshop ) {
			if($eshop->getGroupCode()==$this->code) {
				$eshops[$eshop->getKey()] = $eshop;
			}
		}
		
		return $eshops;
	}
	
}