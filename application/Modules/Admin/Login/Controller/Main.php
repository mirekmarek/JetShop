<?php
/**
 * @copyright Copyright (c) Miroslav Marek <mirek.marek@web-jet.cz>
 * @license EUPL 1.2  https://eupl.eu/1.2/en/
 * @author Miroslav Marek <mirek.marek@web-jet.cz>
 */
namespace JetApplicationModule\Admin\Login;


use Jet\Form;
use Jet\Form_Field_Search;
use Jet\Http_Request;
use Jet\Logger;
use Jet\MVC;
use Jet\Session;
use Jet\Tr;
use Jet\MVC_Controller_Default;
use Jet\Http_Headers;
use Jet\Auth;
use Jet\Navigation_Breadcrumb;
use Jet\UI_messages;
use Jet\Translator;

use JetApplication\Auth_Administrator_User as User;


class Controller_Main extends MVC_Controller_Default
{
	
	/**
	 *
	 */
	public function login_Action(): void
	{
		/**
		 * @var Main $module
		 */
		$module = $this->getModule();
		
		
		if($module->getPINModeAllowed()) {
			$pin = new Form_Field_Search('pin');
			$pin_login_form = new Form('pin_login_form', [$pin]);
			
			if($pin_login_form->catch()) {
				
				$user = User::getByParsonalPin( $pin->getValue() );

				if($user) {
					Auth::loginUser( $user );
					Session::regenerateId();
					
					
					if(
						MVC::getPage()->getId()==MVC::HOMEPAGE_ID &&
						$user->getWelcomePageId()
					) {
						$welcome_page = MVC::getPage( $user->getWelcomePageId() );
						
						Http_Headers::movedTemporary( $welcome_page->getURL() );
					} else {
						Http_Headers::reload();
					}
					
					
				} else {
					$this->view->setVar('pin_login_failed', true );
				}
			}
			
			$this->view->setVar('pin_login_form', $pin_login_form);
		}
		
		
		$form = $module->getLoginForm();
		
		if( $form->catchInput() ) {
			if( $form->validate() ) {
				$data = $form->getValues();
				if( Auth::login( $data['username'], $data['password'] ) ) {
					Session::regenerateId();
					Http_Headers::reload();
				} else {
					$form->setCommonMessage( Tr::_( 'Invalid username or password!' ) );
				}
			} else {
				$form->setCommonMessage( Tr::_( 'Please enter username and password' ) );
			}
		}
		
		$this->view->setVar( 'login_form', $form );
		
		$this->output( 'login' );
	}
	
	protected function handleLogout(): void
	{
		if(Http_Request::GET()->exists('logout')) {
			Auth::logout();
			Http_Headers::reload(unset_GET_params: ['logout']);
		}
	}
	
	/**
	 *
	 */
	public function is_not_activated_Action(): void
	{
		$this->handleLogout();
		$this->output( 'is-not-activated' );
	}
	
	/**
	 *
	 */
	public function is_blocked_Action(): void
	{
		$this->handleLogout();
		$this->output( 'is-blocked' );
	}
	
	/**
	 *
	 */
	public function must_change_password_Action(): void
	{
		$this->handleLogout();
		/**
		 * @var Main $module
		 */
		$module = $this->getModule();
		$form = $module->getMustChangePasswordForm();
		
		if( $form->catchInput() && $form->validate() ) {
			$data = $form->getValues();
			/**
			 * @var User $user
			 */
			$user = Auth::getCurrentUser();
			
			$user->setPassword( $data['password'] );
			$user->setPasswordIsValid( true );
			$user->setPasswordIsValidTill( null );
			$user->save();
			
			Logger::info(
				event: 'password_changed',
				event_message: 'User ' . $user->getUsername() . ' (id:' . $user->getId() . ') changed password',
				context_object_id: $user->getId(),
				context_object_name: $user->getUsername()
			);
			
			Http_Headers::reload();
		}
		
		$this->view->setVar( 'form', $form );
		
		$this->output( 'must-change-password' );
	}
	
	/**
	 *
	 */
	public function change_password_Action(): void
	{
		/**
		 * @var Main $module
		 */
		$module = $this->getModule();
		
		$form = $module->getChangePasswordForm();
		
		Navigation_Breadcrumb::reset();
		
		
		Navigation_Breadcrumb::addURL(
			Tr::_( 'Change password', [], Translator::COMMON_DICTIONARY )
		);
		
		
		if( $form->catchInput() && $form->validate() ) {
			$data = $form->getValues();
			/**
			 * @var User $user
			 */
			$user = Auth::getCurrentUser();
			
			if( !$user->verifyPassword( $data['current_password'] ) ) {
				$form->setCommonMessage(
					UI_messages::createDanger( Tr::_( 'Current password do not match' ) )
				);
				
			} else {
				
				$user->setPassword( $data['password'] );
				$user->setPasswordIsValid( true );
				$user->setPasswordIsValidTill( null );
				$user->save();
				
				Logger::info(
					event: 'password_changed',
					event_message: 'User ' . $user->getUsername() . ' (id:' . $user->getId() . ') changed password',
					context_object_id: $user->getId(),
					context_object_name: $user->getUsername()
				);
				
				$form->setCommonMessage(
					UI_messages::createSuccess( Tr::_( 'Your password has been changed' ) )
				);
			}
			
			
			//Http_Headers::reload();
		}
		
		$this->view->setVar( 'form', $form );
		
		$this->output( 'change-password' );
	}
	
	
	
}