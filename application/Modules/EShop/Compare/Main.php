<?php
/**
 * @copyright Copyright (c) Miroslav Marek <mirek.marek@web-jet.cz>
 * @license EUPL 1.2  https://eupl.eu/1.2/en/
 * @author Miroslav Marek <mirek.marek@web-jet.cz>
 */
namespace JetApplicationModule\EShop\Compare;

use Jet\MVC_Page_Interface;
use Jet\Session;
use Jet\Tr;
use JetApplication\Product_EShopData;
use JetApplication\Application_Service_EShop_Compare;
use JetApplication\EShop_ModuleUsingTemplate_Interface;
use JetApplication\EShop_ModuleUsingTemplate_Trait;
use JetApplication\EShop_Pages;

class Main extends Application_Service_EShop_Compare implements EShop_ModuleUsingTemplate_Interface
{
	use EShop_ModuleUsingTemplate_Trait;
	
	protected ?Session $session = null;
	protected MVC_Page_Interface|null|bool $page = null;
	
	protected function getSession() : Session
	{
		if(!$this->session) {
			$this->session = new Session('compare');
		}
		
		return $this->session;
	}
	
	public function selectProduct( int $id ) : void
	{
		$session = $this->getSession();
		$products = $session->getValue('products', []);
		if(!is_array($products)) {
			$products = [];
		}
		if(!in_array($id, $products)) {
			$products[] = $id;
		}
		$session->setValue('products', $products);
	}
	
	public function unselectProduct( int $id ) : void
	{
		$session = $this->getSession();
		$products = $session->getValue('products', []);
		if(!is_array($products)) {
			$products = [];
		}
		
		$_products = [];
		foreach($products as $p_id) {
			if($p_id!=$id) {
				$_products[] = $p_id;
			}
		}
		
		$session->setValue('products', $_products);
	}
	
	public function unselectKindOfProduct( int $kind_of_product_id ) : void
	{
		$kinds = [];
		$product_ids = $this->getProductIds();
		if(!$product_ids) {
			return;
		}
		
		$products = Product_EShopData::getActiveList( $product_ids );
		if(!$products) {
			return;
		}
		
		$remove = [];
		
		foreach($products as $product) {
			if($product->getKindId()==$kind_of_product_id) {
				$remove[] = $product->getId();
			}
		}
		
		foreach($remove as $p_id) {
			$this->unselectProduct( $p_id );
		}
		
	}
	
	public function getProductIds() : array
	{
		$session = $this->getSession();
		$products = $session->getValue('products', []);
		if(!is_array($products)) {
			return [];
		}
		
		return $products;
	}
	
	public function getProductIsSelected( int $product_id ) : bool
	{
		return in_array( $product_id, $this->getProductIds() );
	}
	
	
	public function getPage() : ?MVC_Page_Interface
	{
		if($this->page===null) {
			$this->page = EShop_Pages::Compare();
		}
		
		return $this->page?:null;
	}
	
	
	public function renderIntegration(): string
	{
		$page = $this->getPage();
		if(!$page || !$page->getIsActive()) {
			return '';
		}
		
		$view = $this->getView();
		$view->setVar('page', $page);
		
		return $view->render('integration');
	}
	
	public function renderProductButton( Product_EShopData $product, bool $container=true ): string
	{
		$page = $this->getPage();
		if(!$page || !$page->getIsActive()) {
			return '';
		}
		
		$view = $this->getView();
		$view->setVar('id', $product->getId());
		$view->setVar('container', $container);
		
		if($this->getProductIsSelected( $product->getId() )) {
			$res = $view->render('button/selected');
		} else {
			$res = $view->render('button/select');
		}
		
		return $res;
	}
	
	
	public function renderIcon(): string
	{
		return Tr::setCurrentDictionaryTemporary(
			dictionary: $this->module_manifest->getName(),
			action: function() {
				$page = $this->getPage();
				if(!$page || !$page->getIsActive()) {
					return '';
				}
				
				$view = $this->getView();
				$view->setVar('page', $page);
				$view->setVar('product_ids', $this->getProductIds());
				
				return $view->render('icon');
			}
		);
	}
	
}