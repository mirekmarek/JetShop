<?php
/**
 * @copyright Copyright (c) Miroslav Marek <mirek.marek@web-jet.cz>
 * @license EUPL 1.2  https://eupl.eu/1.2/en/
 * @author Miroslav Marek <mirek.marek@web-jet.cz>
 */
namespace JetApplicationModule\Admin\Orders;


use Jet\Db;
use Jet\Http_Request;
use Jet\MVC_Layout;
use JetApplication\Admin_EntityManager_Controller;
use Jet\Tr;
use JetApplication\Application_Service_Admin;
use JetApplication\Order;
use JetApplication\OrderDispatch;


class Controller_Main extends Admin_EntityManager_Controller
{
	
	public function setupListing() : void
	{
		$this->listing_manager->addColumn( new Listing_Column_Number() );
		$this->listing_manager->addColumn( new Listing_Column_Tags() );
		$this->listing_manager->addColumn( new Listing_Column_Customer() );
		$this->listing_manager->addColumn( new Listing_Column_TotalAmountWithVAT() );
		$this->listing_manager->addColumn( new Listing_Column_Items() );
		$this->listing_manager->addColumn( new Listing_Column_DatePurchased() );
		
		$this->listing_manager->addFilter( new Listing_Filter_Source() );
		$this->listing_manager->addFilter( new Listing_Filter_Delay() );
		$this->listing_manager->addFilter( new Listing_Filter_Cancelled() );
		$this->listing_manager->addFilter( new Listing_Filter_PaymentRequired() );
		$this->listing_manager->addFilter( new Listing_Filter_Paid() );
		$this->listing_manager->addFilter( new Listing_Filter_AllItemsAvailable() );
		$this->listing_manager->addFilter( new Listing_Filter_Delivery() );
		$this->listing_manager->addFilter( new Listing_Filter_Payment() );
		$this->listing_manager->addFilter( new Listing_Filter_DatePurchased() );
		$this->listing_manager->addFilter( new Listing_Filter_Customer() );
		$this->listing_manager->addFilter( new Listing_Filter_Product() );
		
		$this->listing_manager->addFilter( new Listing_Filter_Archived() );
		$this->listing_manager->addFilter( new Listing_Filter_EventProblem() );
		
		
		$this->listing_manager->setSearchWhereCreator( function( string $search ) : array {
			$ids = Application_Service_Admin::FulltextSearch()?->searchIds( Order::getEntityType(), $search )??[];
			if(!$ids) {
				$ids = [
					'id' => $ids
				];
			}
			
			$limit = 500;
			if(count($ids) > $limit) {
				$ids = array_slice( $ids, 0, $limit );
			}
			
			return [
				'id' => $ids
			];
		} );
		
		$this->listing_manager->setDefaultColumnsSchema([
			'eshop',
			'number',
			Listing_Column_Tags::KEY,
			Listing_Column_Customer::KEY,
			Listing_Column_TotalAmountWithVAT::KEY,
			Listing_Column_Items::KEY,
			Listing_Column_DatePurchased::KEY,
			'status'
		]);
		
		$this->listing_manager->setCustomBtnRenderer( function() : string {
			return $this->view->render('list/toolbar');
		} );
		
		$this->listing_manager->addHandler( new Listing_Handler_DispatchAllReady() );
		
		$this->listing_manager->setDefaultSort('-date_purchased');
		
		
		$this->listing_manager->setCustomBtnRenderer( function() {
			return $this->view->render('warnings');
		} );
		
	}
	

	public function add_Action() : void
	{
	}
	
	public function edit_main_Action() : void
	{
		/**
		 * @var Order $order
		 */
		$order = $this->current_item;
		
		if(($sent_email=Application_Service_Admin::EntityEdit()->handleShowSentEmail( $order ))) {
			$this->content->output( $sent_email );
			return;
		}
		
		$this->setBreadcrumbNavigation(
			Tr::_( 'Order <b>%NUMBER%</b>', [ 'NUMBER' => $order->getNumber() ] )
		);
		
		$this->view->setVar( 'order', $order );
		$this->view->setVar('listing', $this->getListing());
		
		Plugin::initPlugins( $this->view, $order );
		$this->getEditorManager()->setPlugins( Plugin::getPlugins() );
		
		if(Main::getCurrentUserCanEdit()) {
			Plugin::handlePlugins();
		}
		
		if(Http_Request::GET()->exists('print')) {
			MVC_Layout::getCurrentLayout()->setScriptName('plain');
			$this->output( 'print' );
		} else {
			$this->output( 'edit' );
		}
	}
	
	
}