<?php
/**
 * @copyright Copyright (c) Miroslav Marek <mirek.marek@web-jet.cz>
 * @license EUPL 1.2  https://eupl.eu/1.2/en/
 * @author Miroslav Marek <mirek.marek@web-jet.cz>
 */
namespace JetApplicationModule\Admin\ManageAccess\Administrators\Users;


use Jet\Logger;
use Jet\MVC_Layout;
use JetApplication\Auth_Administrator_User as User;

use Jet\MVC_Controller_Router_AddEditDelete;
use Jet\MVC_Controller_Default;
use Jet\MVC_View;
use Jet\UI_messages;
use Jet\Http_Headers;
use Jet\Http_Request;
use Jet\Tr;
use Jet\Navigation_Breadcrumb;


class Controller_Main extends MVC_Controller_Default
{

	protected ?MVC_Controller_Router_AddEditDelete $router = null;

	protected ?User $user = null;
	
	protected ?Listing $listing = null;
	
	public function getControllerRouter(): MVC_Controller_Router_AddEditDelete
	{
		if( !$this->router ) {
			$this->router = new MVC_Controller_Router_AddEditDelete(
				controller: $this,
				item_catcher: function( $id ) : bool {
					return (bool)($this->user = User::get( (int)$id ));
				},
				actions_map: [
					'listing' => Main::ACTION_GET,
					'view'    => Main::ACTION_GET,
					'add'     => Main::ACTION_ADD,
					'edit'    => Main::ACTION_UPDATE,
					'delete'  => Main::ACTION_DELETE,
				]
			);

			$this->router->addAction( 'reset_password', Main::ACTION_UPDATE )
				->setResolver( function() {
					return (
						Http_Request::GET()->getString( 'action' ) == 'reset_password' &&
						($this->user = User::get( Http_Request::GET()->getInt( 'id' ) ))
					);
				} )
				->setURICreator( function( $id ) {
					return Http_Request::currentURI( [
						'id' => $id,
						'action' => 'reset_password'
					] );
				} );
			
			$this->router->addAction( 'reset_personal_pin', Main::ACTION_UPDATE )
				->setResolver( function() {
					return (
						Http_Request::GET()->getString( 'action' ) == 'reset_personal_pin' &&
						($this->user = User::get( Http_Request::GET()->getInt( 'id' ) ))
					);
				} )
				->setURICreator( function( $id ) {
					return Http_Request::currentURI( [
						'id' => $id,
						'action' => 'reset_personal_pin'
					] );
				} );
			
			$this->router->addAction( 'show_personal_card', Main::ACTION_UPDATE )
				->setResolver( function() {
					return (
						Http_Request::GET()->getString( 'action' ) == 'show_personal_card' &&
						($this->user = User::get( Http_Request::GET()->getInt( 'id' ) ))
					);
				} )
				->setURICreator( function( $id ) {
					return Http_Request::currentURI( [
						'id' => $id,
						'action' => 'show_personal_card'
					] );
				} );
			
			
			foreach($this->getListing()->getOperations() as $operation) {
				$this->router->addAction( 'bulk_operation_'.$operation->getKey(), Main::ACTION_UPDATE  )
					->setResolver(function() use ($operation) {
						return Http_Request::GET()->getString( 'bulk_operation' ) == $operation->getKey();
					})
					->setURICreator( function() use ($operation) {
						return Http_Request::currentURI( [
							'bulk_operation' => $operation->getKey()
						] );
					} );
			}
			
		}

		return $this->router;
	}
	
	protected function getListing() : Listing
	{
		if(!$this->listing) {
			$column_view = new MVC_View( $this->view->getScriptsDir().'list/column/' );
			$column_view->setController( $this );
			$filter_view = new MVC_View( $this->view->getScriptsDir().'list/filter/' );
			$filter_view->setController( $this );
			
			$this->listing = new Listing(
				column_view: $column_view,
				filter_view: $filter_view
			);
		}
		
		return $this->listing;
	}
	

	public function listing_Action(): void
	{

		$listing = $this->getListing();
		$listing->handle();

		$this->view->setVar( 'listing', $listing );

		$this->output( 'list' );
	}
	
	protected function handleListingOnDetail() : void
	{
		$listing = $this->getListing();
		$listing->handle();
		
		$list_uri = $listing->getURI();
		Navigation_Breadcrumb::getItems()[1]->setURL( $list_uri );
		$this->view->setVar( 'list_url', $list_uri );
	}

	/**
	 *
	 */
	public function add_Action(): void
	{
		$this->handleListingOnDetail();
		Navigation_Breadcrumb::addURL( Tr::_( 'Create a new User' ) );

		$user = new User();


		$form = $user->getAddForm();

		if( $user->catchAddForm() ) {
			$password = User::generatePassword();
			$user->setPassword( $password );
			$user->save();

			Logger::success(
				event: 'admin_user_created',
				event_message: 'User created',
				context_object_id: $user->getId(),
				context_object_name: $user->getUsername(),
				context_object_data: $user
			);


			$this->module->sendWelcomeEmail( $user, $password );

			UI_messages::success(
				Tr::_( 'User <b>%USERNAME%</b> has been created', ['USERNAME' => $user->getUsername()] )
			);

			Http_Headers::reload( ['id' => $user->getId()], ['action'] );
		}

		$this->view->setVar( 'form', $form );
		$this->view->setVar( 'user', $user );

		$this->output( 'edit' );

	}

	/**
	 *
	 */
	public function reset_password_Action(): void
	{
		$user = $this->user;

		$this->module->resetPassword( $user );
		
		UI_messages::success( Tr::_( 'Password has been re-generated', ['USERNAME' => $user->getUsername()] ) );
		Http_Headers::reload( [], ['action'] );

	}
	
	public function reset_personal_pin_Action() : void
	{
		$user = $this->user;
		
		$user->generatePersonalPin();
		
		UI_messages::success( Tr::_( 'Personal PIN has been re-generated', ['USERNAME' => $user->getUsername()] ) );
		Http_Headers::reload( [], ['action'] );
		
	}

	/**
	 *
	 */
	public function edit_Action(): void
	{
		$this->handleListingOnDetail();
		$user = $this->user;
		
		Navigation_Breadcrumb::addURL( Tr::_( 'Edit user account <b>%USERNAME%</b>', ['USERNAME' => $user->getUsername()] ) );

		$form = $user->getEditForm();

		if( $user->catchEditForm() ) {

			$user->save();


			Logger::success(
				event: 'admin_user_updated',
				event_message: 'User updated',
				context_object_id: $user->getId(),
				context_object_name: $user->getUsername(),
				context_object_data: $user
			);

			UI_messages::success(
				Tr::_( 'User <b>%USERNAME%</b> has been updated', ['USERNAME' => $user->getUsername()] )
			);

			Http_Headers::reload();
		}

		$this->view->setVar( 'form', $form );
		$this->view->setVar( 'user', $user );

		$this->output( 'edit' );

	}

	/**
	 *
	 */
	public function view_Action(): void
	{
		$this->handleListingOnDetail();
		
		$user = $this->user;
		
		Navigation_Breadcrumb::addURL(
			Tr::_( 'User account detail <b>%USERNAME%</b>', ['USERNAME' => $user->getUsername()] )
		);

		$form = $user->getEditForm();

		$form->setIsReadonly();

		$this->view->setVar( 'form', $form );
		$this->view->setVar( 'user', $user );

		$this->output( 'edit' );

	}

	/**
	 *
	 */
	public function delete_Action(): void
	{
		$this->handleListingOnDetail();
		
		$user = $this->user;
		
		Navigation_Breadcrumb::addURL(
			Tr::_( 'Delete user account <b>%USERNAME%</b>', ['USERNAME' => $user->getUsername()] )
		);

		if( Http_Request::POST()->getString( 'delete' ) == 'yes' ) {
			$user->delete();

			Logger::success(
				event: 'admin_user_deleted',
				event_message: 'User deleted',
				context_object_id: $user->getId(),
				context_object_name: $user->getUsername(),
				context_object_data: $user
			);

			UI_messages::info(
				Tr::_( 'User <b>%USERNAME%</b> has been deleted', ['USERNAME' => $user->getUsername()] )
			);

			Http_Headers::reload( [], [
				'action',
				'id'
			] );
		}


		$this->view->setVar( 'user', $user );

		$this->output( 'delete-confirm' );
	}
	
	public function bulk_operation_block_Action() : void
	{
		$listing = $this->getListing();
		$listing->handle();
		$listing->operation( Listing_Operation_Block::KEY )->perform();
		
		UI_messages::info(
			Tr::_( 'The filtered users have been blocked' )
		);
		
		
		Http_Headers::reload( unset_GET_params: [
			'bulk_operation'
		] );
	}
	
	public function bulk_operation_unblock_Action() : void
	{
		$listing = $this->getListing();
		$listing->handle();
		$listing->operation( Listing_Operation_Unblock::KEY )->perform();
		
		UI_messages::info(
			Tr::_( 'The filtered users have been unblocked' )
		);
		
		Http_Headers::reload( unset_GET_params: [
			'bulk_operation'
		] );
	}
	
	public function show_personal_card_Action() : void
	{
		MVC_Layout::getCurrentLayout()->setScriptName('plain');
		
		$this->view->setVar( 'user', $this->user );
		
		$this->output( 'personal-card' );
	}
	
}