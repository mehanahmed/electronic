<?php
/**
 * catalog/controller/extension/payment/SSLCommerce.php
 *
 * Copyright (c) 2009-2019 Software Shop Limited
 *
 * LICENSE:
 *
 * This payment module is free software; you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published
 * by the Free Software Foundation; either version 3 of the License, or (at
 * your option) any later version.
 *
 * This payment module is distributed in the hope that it will be useful, but
 * WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY
 * or FITNESS FOR A PARTICULAR PURPOSE. See the GNU Lesser General Public
 * License for more details.
 *
 * @author     Prabal Mallick(prabal.mallick@sslwireless.com), C.M.Sayedur Rahman(cmsayed@gmail.com)
 * @copyright  2009-2019 SSLCommerz
 * @license    http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @version    3.0.0
 */

class ControllerExtensionPaymentSSLCommerce extends Controller {
	
	public function index() {
		$data['button_confirm'] = $this->language->get('button_confirm');

		$this->load->model('checkout/order');

		$order_info = $this->model_checkout_order->getOrder($this->session->data['order_id']);

		$data['store_id'] = $this->config->get('payment_SSLCommerce_merchant');
		$data['tran_id'] = $this->session->data['order_id'];
		$data['total_amount'] = $this->currency->format($order_info['total'], $order_info['currency_code'], $order_info['currency_value'], false);

		// the store password never goes into the page: sendrequest() sends it to SSLCommerz from the server
		$data['cus_name'] = $order_info['payment_firstname'] . ' ' . $order_info['payment_lastname'];
		$data['cus_add1'] = $order_info['payment_address_1'];
		$data['cus_add2'] = $order_info['payment_address_2'];
		$data['cus_city'] = $order_info['payment_city'];
		$data['cus_state'] = $order_info['payment_zone'];
		$data['cus_postcode'] = $order_info['payment_postcode'];
		$data['cus_country'] = $order_info['payment_country'];
		$data['cus_phone'] = $order_info['telephone'];
		$data['cus_email'] = $order_info['email'];

		if ($this->cart->hasShipping()) {
			$data['ship_name'] = $order_info['shipping_firstname'] . ' ' . $order_info['shipping_lastname'];
			$data['ship_add1'] = $order_info['shipping_address_1'];
			$data['ship_add2'] = $order_info['shipping_address_2'];
			$data['ship_city'] = $order_info['shipping_city'];
			$data['ship_state'] = $order_info['shipping_zone'];
			$data['ship_postcode'] = $order_info['shipping_postcode'];
			$data['ship_country'] = $order_info['shipping_country'];
		} else {
			$data['ship_name'] = '';
			$data['ship_add1'] = '';
			$data['ship_add2'] = '';
			$data['ship_city'] = '';
			$data['ship_state'] = '';
			$data['ship_postcode'] = '';
			$data['ship_country'] = '';
		}
              
		$data['currency'] = $order_info['currency_code'];
		$data['success_url'] = $this->url->link('extension/payment/SSLCommerce/callback', '', 'SSL');
        $data['fail_url'] = $this->url->link('extension/payment/SSLCommerce/Failed', '', 'SSL');
        $data['cancel_url'] = $this->url->link('extension/payment/SSLCommerce/Cancelled', '', 'SSL');

		$products = '';
		
		
		foreach ($this->cart->getProducts() as $product) {
    		$products .= $product['quantity'] . ' x ' . $product['name'] . ', ';
    	}		
		
		$data['detail1_text'] = $products;
		
		
		if($this->config->get('payment_SSLCommerce_test')=='live') {
				$data['process_url'] = $this->url->link('extension/payment/SSLCommerce/sendrequest', '', 'SSL');
			}
		else {
				$data['process_url'] = $this->url->link('extension/payment/SSLCommerce/sendrequest', '', 'SSL');
			}


		if (file_exists(DIR_TEMPLATE . $this->config->get('config_template') . '/template/extension/payment/SSLCommerce')) {
			return $this->load->view($this->config->get('config_template') . '/template/extension/payment/SSLCommerce', $data);
		} else {
			return $this->load->view('extension/payment/SSLCommerce', $data);
		}
	}

	public function sendrequest()
	{
		$this->load->model('checkout/order');

		$order_info = isset($this->session->data['order_id']) ? $this->model_checkout_order->getOrder($this->session->data['order_id']) : false;
		if (!$order_info) {
			exit('Invalid order.');
		}
		$data['store_id'] = $this->config->get('payment_SSLCommerce_merchant');
		$data['tran_id'] = $order_info['order_id'];
		// amount and currency come from the order, never from the browser form
		$data['total_amount'] = $this->currency->format($order_info['total'], $order_info['currency_code'], $order_info['currency_value'], false);
		
		$data['store_passwd'] = $this->config->get('payment_SSLCommerce_password');

		$data['cus_name'] = $_POST['cus_name'];
		$data['cus_add1'] = $order_info['payment_address_1'];
		$data['cus_add2'] = $order_info['payment_address_2'];
		$data['cus_city'] = $order_info['payment_city'];
		$data['cus_state'] = $order_info['payment_zone'];
		$data['cus_postcode'] = $order_info['payment_postcode'];
		$data['cus_country'] = $order_info['payment_country'];
		$data['cus_phone'] = $order_info['telephone'];
		$data['cus_email'] = $_POST['cus_email'];
		if ($this->cart->hasShipping()) {
			$data['ship_name'] = $order_info['shipping_firstname'] . ' ' . $order_info['shipping_lastname'];
			$data['ship_add1'] = $order_info['shipping_address_1'];
			$data['ship_add2'] = $order_info['shipping_address_2'];
			$data['ship_city'] = $order_info['shipping_city'];
			$data['ship_state'] = $order_info['shipping_zone'];
			$data['ship_postcode'] = $order_info['shipping_postcode'];
			$data['ship_country'] = $order_info['shipping_country'];
		} else {
			$data['ship_name'] = '';
			$data['ship_add1'] = '';
			$data['ship_add2'] = '';
			$data['ship_city'] = '';
			$data['ship_state'] = '';
			$data['ship_postcode'] = '';
			$data['ship_country'] = '';
		}
		$data['currency'] = $order_info['currency_code'];
		$data['success_url'] = $this->url->link('extension/payment/SSLCommerce/callback', '', 'SSL');
        $data['fail_url'] = $this->url->link('extension/payment/SSLCommerce/Failed', '', 'SSL');
        $data['cancel_url'] = $this->url->link('extension/payment/SSLCommerce/Cancelled', '', 'SSL');
        
        // $data['fail_url'] = $this->url->link('checkout/failure', '', 'SSL');
        // $data['cancel_url'] = $this->url->link('checkout/cart', '', 'SSL');

        if($this->config->get('payment_SSLCommerce_test')=='live') 
		{
			$redirect_url = 'https://securepay.sslcommerz.com/gwprocess/v3/api.php';
		}
		else 
		{
			$redirect_url = 'https://sandbox.sslcommerz.com/gwprocess/v3/api.php';
		}

		$handle = curl_init();
		curl_setopt($handle, CURLOPT_URL, $redirect_url);
		curl_setopt($handle, CURLOPT_TIMEOUT, 10);
		curl_setopt($handle, CURLOPT_CONNECTTIMEOUT, 10);
		curl_setopt($handle, CURLOPT_POST, 1 );
		curl_setopt($handle, CURLOPT_POSTFIELDS, $data);
		curl_setopt($handle, CURLOPT_RETURNTRANSFER, true);
		$content = curl_exec($handle );
		$code = curl_getinfo($handle, CURLINFO_HTTP_CODE);
		
		if($code == 200 && !( curl_errno($handle))) 
		{
		  	curl_close( $handle);
		  	$sslcommerzResponse = $content;
            // print_r($sslcommerzResponse);exit;		  
			# PARSE THE JSON RESPONSE
		  	$sslcz = json_decode($sslcommerzResponse, true );
		  	if($sslcz['status']=='SUCCESS')
		  	{
				// the order stays unconfirmed (status 0, no stock or coupon taken) until SSLCommerz confirms the payment.
				// Remember it was sent to the gateway: checkout then starts a new order instead of rewriting this one,
				// so a payment completed here still matches when its notice arrives late.
				$this->session->data['bx_sslcz_order_id'] = (int)$order_info['order_id'];
                if(isset($sslcz['GatewayPageURL']) && $sslcz['GatewayPageURL'] != '') 
                {
                    //header("Location: " . $this->sslc_data['GatewayPageURL']);
                    echo "
                        <script>
                            window.location.href = '" . $sslcz['GatewayPageURL'] . "';
                        </script>
                    ";
                    exit;
                } 
                else 
                {
                    $this->error = "No redirect URL found!";
                    return $this->error;
                }
            }
            else if($sslcz['status']=='FAILED')
		  	{
		     	echo "FAILED TO CONNECT WITH SSLCOMMERZ API";
		     	echo "<br/>Status: ".$sslcz['status'];
		      	echo "<br/>Failed Reason: ".$sslcz['failedreason'];
		    	exit;
		  	}
		}
		else
		{
			echo "CURL not activate!";
		}
	}
	
	// Failed/cancelled returns are unauthenticated POSTs, so they only redirect; an unpaid order simply stays unpaid.
	public function Failed()
	{
		$this->response->redirect($this->url->link('checkout/failure', '', 'SSL'));
	}

	public function Cancelled()
	{
		$this->response->redirect($this->url->link('checkout/cart', '', 'SSL'));
	}

	// SSLCommerz validation ids are plain letters and digits. Anything else ("&Store_Id=...#") would let a
	// caller point the validation request at their own merchant account, so it is dropped.
	private static function cleanValId($val_id)
	{
		$val_id = is_string($val_id) ? trim(urldecode($val_id)) : '';

		return preg_match('/^[A-Za-z0-9]{1,64}$/', $val_id) ? $val_id : '';
	}

	// The order read under a per-order lock (held until this request ends). SSLCommerz's IPN and the customer's
	// browser often arrive together; without it both see an unpaid order and both confirm it, taking stock and the
	// coupon twice.
	private function lockedOrder($order_id)
	{
		$this->db->query("SELECT GET_LOCK('" . $this->db->escape(DB_DATABASE . '.sslcz_' . (int)$order_id) . "', 10)");

		return $this->model_checkout_order->getOrder($order_id);
	}

	// Still waiting for its payment: never confirmed (0), or Pending from the old "Order Initiated" step.
	// Anything else was already handled, so a replayed or late notice must not move it.
	private static function awaitingPayment($order_status_id, $pending_status_id)
	{
		return (int)$order_status_id === 0 || (int)$order_status_id === (int)$pending_status_id;
	}

	// SSLCommerz flags likely fraud with risk_level 1: those go to the review status, not paid.
	private static function paidStatusFor($risk_level, $paid_status_id, $risk_status_id)
	{
		return (string)$risk_level === '1' ? (int)$risk_status_id : (int)$paid_status_id;
	}

	// True only when SSLCommerz's own validation says this exact order was paid in full.
	private static function paymentMatchesOrder($result, $order_id, $order_total, $currency_code)
	{
		return is_object($result)
			&& isset($result->status, $result->tran_id, $result->currency_type, $result->currency_amount)
			&& in_array($result->status, array('VALID', 'VALIDATED'), true)
			&& (string)$result->tran_id === (string)$order_id
			&& $result->currency_type === $currency_code
			&& abs((float)$result->currency_amount - (float)$order_total) < 0.01;
	}
	
	
	public function callback() 
	{
		$SSLCommerce_test = $this->config->get('payment_SSLCommerce_test');
        $store_id = urldecode($this->config->get('payment_SSLCommerce_merchant'));
        $store_passwd = urldecode($this->config->get('payment_SSLCommerce_password'));
        if (isset($_POST['tran_id'])) 
        {
			$order_id = $_POST['tran_id'];
		} 
		else 
		{
			$order_id = 0;
		}
        if (isset($_POST['amount'])) 
        {
            $total=$_POST['amount'];
		}
		else
        {
            $total='';	
        }
		if(isset($_POST['val_id']))
		{
			$val_id = self::cleanValId($_POST['val_id']);
		}
		else 
		{
			 $val_id = ''; 
		}
		if(!isset($_POST['tran_id']) || !isset($_POST['val_id']) || !isset($_POST['amount']))
		{
		    echo "Invalid Information";
		    exit;
		}
    
					
		$this->load->model('checkout/order');
		$order_info = $this->model_checkout_order->getOrder($order_id);
        $amount = $this->currency->format($order_info['total'], $order_info['currency_code'], $order_info['currency_value'], false);
			
        if($this->config->get('payment_SSLCommerce_test')=='live')
        {
            $requested_url = ("https://securepay.sslcommerz.com/validator/api/validationserverAPI.php?val_id=".$val_id."&Store_Id=".$store_id."&Store_Passwd=".$store_passwd."&v=1&format=json");
        } 
        else
        {
            $requested_url = ("https://sandbox.sslcommerz.com/validator/api/validationserverAPI.php?val_id=".$val_id."&Store_Id=".$store_id."&Store_Passwd=".$store_passwd."&v=1&format=json");  
        }  
				
        $status = 'failed';
        $handle = curl_init();
        curl_setopt($handle, CURLOPT_URL, $requested_url); curl_setopt($handle, CURLOPT_TIMEOUT, 10); curl_setopt($handle, CURLOPT_CONNECTTIMEOUT, 10); // a hung gateway must not hold every PHP worker
        curl_setopt($handle, CURLOPT_RETURNTRANSFER, true);

        $result = curl_exec($handle);

        // echo "<pre>";
        // print_r($result);exit;

        $code = curl_getinfo($handle, CURLINFO_HTTP_CODE);

        if($code == 200 && !( curl_errno($handle)))
        {	
        	# TO CONVERT AS ARRAY
        	# $result = json_decode($result, true);
        	# $status = $result['status'];	
        	
        	# TO CONVERT AS OBJECT
        	$result = json_decode($result);
        		//print_r($result);
        	# TRANSACTION INFO
        	$status = $result->status;	
        	$tran_date = $result->tran_date;
        	$tran_id = $result->tran_id;
        	$val_id = $result->val_id;
        	$amount = $result->amount;
        	$store_amount = $result->store_amount;
        	$bank_tran_id = $result->bank_tran_id;
        	$card_type = $result->card_type;
        	
        	# ISSUER INFO
        	$card_no = $result->card_no;
        	$card_issuer = $result->card_issuer;
        	$card_brand = $result->card_brand;
        	$card_issuer_country = $result->card_issuer_country;
        	$card_issuer_country_code = $result->card_issuer_country_code;   
        	
        	//Payment Risk Status
        	$risk_level = $result->risk_level;
        	$risk_title = $result->risk_title;
        
            if($status=='VALID')
            {
                if($risk_level==0){ $status = 'success';}
                if($risk_level==1){ $status = 'risk';} 
            }
            elseif($status=='VALIDATED'){
                if($risk_level==0){ $status = 'success';}
                if($risk_level==1){ $status = 'risk';} 
            }
            else
            {
                 $status = 'failed';
            }
        }

        if (!$order_info || !self::paymentMatchesOrder($result, $order_id, $this->currency->format($order_info['total'], $order_info['currency_code'], $order_info['currency_value'], false), $order_info['currency_code'])) {
            $status = 'failed';
        }

        $data['breadcrumbs'] = array();

			$data['breadcrumbs'][] = array(
				'text' => $this->language->get('text_home'),
				'href' => $this->url->link('common/home')
			);

			$data['breadcrumbs'][] = array(
				'text' => $this->language->get('text_basket'),
				'href' => $this->url->link('checkout/cart')
			);

			$data['breadcrumbs'][] = array(
				'text' => $this->language->get('text_checkout'),
				'href' => $this->url->link('checkout/checkout', '', 'SSL')
			);

			$data['breadcrumbs'][] = array(
				'text' => $this->language->get('text_failed'),
				'href' => $this->url->link('checkout/success')
			);

			$data['heading_title'] = $this->language->get('text_failed');

			
			$data['button_continue'] = $this->language->get('button_continue');
						
		    if ($order_info && $status) {
			$this->language->load('extension/payment/SSLCommerce');
	
			$data['title'] = sprintf($this->language->get('heading_title'), $this->config->get('config_name'));
	
			if (!isset($this->request->server['HTTPS']) || ($this->request->server['HTTPS'] != 'on')) {
				$data['base'] = HTTP_SERVER;
			} else {
				$data['base'] = HTTPS_SERVER;
			}
	
			$data['language'] = $this->language->get('code');
			$data['direction'] = $this->language->get('direction');
	
			$data['heading_title'] = sprintf($this->language->get('heading_title'), $this->config->get('config_name'));
	
			$data['text_response'] = $this->language->get('text_response');
			$data['text_success'] = $this->language->get('text_success');
			$data['text_success_wait'] = sprintf($this->language->get('text_success_wait'), $this->url->link('checkout/success'));
			$data['text_failure'] = $this->language->get('text_failure');
			$data['text_failure_wait'] = sprintf($this->language->get('text_failure_wait'), $this->url->link('checkout/cart'));
	
	        $msg='';
	
			if (isset($status) && $status == 'success') 
			{
				    $this->load->model('checkout/order');
                    $locked = $this->lockedOrder($order_id);
                    $order_status = $locked ? $locked['order_status'] : '';
		    	    if ($locked && self::awaitingPayment($locked['order_status_id'], $this->config->get('config_order_status_id')))
					{
					    $message = '';
    					$message .= 'Payment Status = ' . $status . "\n";
    					$message .= 'Bank txnid = ' . $bank_tran_id . "\n";
    					$message .= 'Your Oder id = ' . $tran_id . "\n";
    					$message .= 'Payment Date = ' . $tran_date . "\n";  
    					$message .= 'Card Number = ' .$card_no . "\n"; 
    					$message .= 'Card Type = ' .$card_brand .'-'. $card_type . "\n"; 
    					$message .= 'Transaction Risk Level = ' .$risk_level . "\n"; 
    					$message .= 'Transaction Risk Description = ' .$risk_title . "\n";
    				    if ($_POST['currency_amount'] == $result->currency_amount) 
    					{
							if($_POST['card_type'] != "")
							{
				                $this->model_checkout_order->addOrderHistory($_POST['tran_id'], $this->config->get('config_order_status_id'));
				                // only a Pending order moves to paid: a replayed callback must not reopen a cancelled or shipped order
				                $this->model_checkout_order->addOrderHistory($order_id, $this->config->get('payment_SSLCommerce_order_status_id'), $message, false);
							}
							else
        					{
        						$msg= "Invalid Card Type!";
        					}
						}
						else
    					{
    						$msg= "Your Paid Amount is Mismatched!";
    					}
					}
					elseif($order_status == 'Processing' || $order_status == 'Complete' || $order_status == 'Processed')
					{
					    $message = '';
					    $message .= 'Transaction Done By IPN: '. $order_status. "\n";
					    $message .= 'Payment Status = ' . $status . "\n";
    					$message .= 'Bank txnid = ' . $bank_tran_id . "\n";
    					$message .= 'Your Oder id = ' . $tran_id . "\n";
    					$message .= 'Payment Date = ' . $tran_date . "\n";  
    					$message .= 'Card Number = ' .$card_no . "\n"; 
    					$message .= 'Card Type = ' .$card_brand .'-'. $card_type . "\n"; 
    					$message .= 'Transaction Risk Level = ' .$risk_level . "\n"; 
    					$message .= 'Transaction Risk Description = ' .$risk_title . "\n";
					}
					else
					{
						$msg= "Order Status Not Pending!";
					}

					
	
	                $error='';
                    $data['text_message'] = sprintf('your payment was successfully received', $error, $this->url->link('information/contact'));
        			$data['continue'] = $this->url->link('checkout/success');
                    $data['column_left'] = $this->load->controller('common/column_left');
        			$data['column_right'] = $this->load->controller('common/column_right');
        			$data['content_top'] = $this->load->controller('common/content_top');
        			$data['content_bottom'] = $this->load->controller('common/content_bottom');
        			$data['footer'] = $this->load->controller('common/footer');
        			$data['header'] = $this->load->controller('common/header');
                    //echo $msg;
        			if (file_exists(DIR_TEMPLATE . $this->config->get('config_template') . '/template/extension/payment/success')) 
        			{
        				$this->response->setOutput($this->load->view($this->config->get('config_template') . '/template/extension/payment/success', $data));
        			} 
        			else 
        			{
        				$this->response->setOutput($this->load->view('extension/payment/success', $data));
        			}

			}
			else if (isset($status) && $status == 'risk') 
			{
			    $msg = '';
				$this->load->model('checkout/order');
				$locked = $this->lockedOrder($order_id);
				$pending = $locked && self::awaitingPayment($locked['order_status_id'], $this->config->get('config_order_status_id')); // a replayed risk callback must not move an order already handled

				if ($pending) {
					$this->model_checkout_order->addOrderHistory($_POST['tran_id'], $this->config->get('config_order_status_id'));
				}
				
	
				$message = '';
	
				
					$message .= 'Payment Status = ' . $status . "\n";
				    
					$message .= 'Bank txnid = ' . $bank_tran_id . "\n";
				   
					$message .= 'Your Oder id = ' . $tran_id . "\n";
					
					$message .= 'Payment Date = ' . $tran_date . "\n";  
				   
					$message .= 'Card Number = ' .$card_no . "\n"; 
				   
					$message .= 'Card Type = ' .$card_brand .'-'. $card_type . "\n"; 
				    
					$message .= 'Transaction Risk Level = ' .$risk_level . "\n"; 
				   
					$message .= 'Transaction Risk Description = ' .$risk_title . "\n"; 
					
				if ($pending) {
					$this->model_checkout_order->addOrderHistory($order_id, $this->config->get('payment_SSLCommerce_order_risk_id'), $message, false);
				}
				//$this->model_checkout_order->update($order_id, $this->config->get('payment_SSLCommerce_order_risk_id'), $message, false);
	
				$data['continue'] = $this->url->link('checkout/checkout');
                $data['column_left'] = $this->load->controller('common/column_left');
    			$data['column_right'] = $this->load->controller('common/column_right');
    			$data['content_top'] = $this->load->controller('common/content_top');
    			$data['content_bottom'] = $this->load->controller('common/content_bottom');
    			$data['footer'] = $this->load->controller('common/footer');
    			$data['header'] = $this->load->controller('common/header');

				if (file_exists(DIR_TEMPLATE . $this->config->get('config_template') . '/template/extension/payment/Commerce_risk')) {
					$this->response->setOutput($this->load->view($this->config->get('config_template') . '/template/extension/payment/Commerce_risk', $data));
				} else {
					$this->response->setOutput($this->load->view('extension/payment/Commerce_risk', $data));
				}

			} else {
				
			$data['continue'] = $this->url->link('checkout/cart');
            $data['column_left'] = $this->load->controller('common/column_left');
			$data['column_right'] = $this->load->controller('common/column_right');
			$data['content_top'] = $this->load->controller('common/content_top');
			$data['content_bottom'] = $this->load->controller('common/content_bottom');
			$data['footer'] = $this->load->controller('common/footer');
			$data['header'] = $this->load->controller('common/header');

			if (file_exists(DIR_TEMPLATE . $this->config->get('config_template') . '/template/extension/payment/Commerce_failure')) {
				$this->response->setOutput($this->load->view($this->config->get('config_template') . '/template/extension/payment/Commerce_failure', $data));
			} else {
				$this->response->setOutput($this->load->view('extension/payment/Commerce_failure', $data));
			}
	

			}
		}
	}
	
	
		public function sslcommerz_ipn()
		{
			$this->load->model('checkout/order');
			$order_id = $_POST['tran_id'];
			$val_id = self::cleanValId($_POST['val_id']);
			$status = $_POST['status'];
			
			$order_info = $this->model_checkout_order->getOrder($order_id);
			$store_passwd = $this->config->get('payment_SSLCommerce_password');
			$store_id = $this->config->get('payment_SSLCommerce_merchant');

			$order_status = $order_info['order_status'];
			$amount_rat = $_POST['amount'];
			
			if($status == 'FAILED' || $status == 'CANCELLED')
			{
			    // unverified notice: acknowledge only, an unpaid order stays unpaid
			    echo "Order ".$status." By IPN";
			}
			elseif($status == 'VALID' || $status == 'VALIDATED')
			{
			    if($this->config->get('payment_SSLCommerce_test')=='live') 
    			{
    				$valid_url_own = ("https://securepay.sslcommerz.com/validator/api/validationserverAPI.php?val_id=".$val_id."&Store_Id=".$store_id."&Store_Passwd=".$store_passwd."&v=1&format=json"); 	 
    			} 
    			else
    			{
    				$valid_url_own = ("https://sandbox.sslcommerz.com/validator/api/validationserverAPI.php?val_id=".$val_id."&Store_Id=".$store_id."&Store_Passwd=".$store_passwd."&v=1&format=json");  
    			}
    
    			$handle = curl_init();
    			curl_setopt($handle, CURLOPT_URL, $valid_url_own); curl_setopt($handle, CURLOPT_TIMEOUT, 10); curl_setopt($handle, CURLOPT_CONNECTTIMEOUT, 10); // a hung gateway must not hold every PHP worker
    			curl_setopt($handle, CURLOPT_RETURNTRANSFER, true);

    			$result = curl_exec($handle);
    			  	
    			
    			$code = curl_getinfo($handle, CURLINFO_HTTP_CODE);
    				
    			if($code == 200 && !( curl_errno($handle)))
    			{	
    				$result = json_decode($result);
    
    				if($order_info && self::paymentMatchesOrder($result, $order_id, $this->currency->format($order_info['total'], $order_info['currency_code'], $order_info['currency_value'], false), $order_info['currency_code']))
    				{
    					if ($_POST['currency_amount'] == $result->currency_amount) 
    					{
    						if($result->status=='VALIDATED' || $result->status=='VALID')
    						{
    							$locked = $this->lockedOrder($order_id);

    							if ($locked && self::awaitingPayment($locked['order_status_id'], $this->config->get('config_order_status_id')))
    							{
    								if($_POST['card_type'] != "")
    								{
    									// same rule as the browser callback: a payment SSLCommerz flags as risky goes to review
    									$risk = isset($result->risk_level) ? $result->risk_level : '0';
    									$this->model_checkout_order->addOrderHistory($order_id, self::paidStatusFor($risk, $this->config->get('payment_SSLCommerce_order_status_id'), $this->config->get('payment_SSLCommerce_order_risk_id') ?: $this->config->get('config_order_status_id')), 'IPN Triggerd' . ($risk == '1' ? ': risky payment, check before shipping' : ''), false);
    									$msg =  "Hash validation success.";
    								}
    								else
    								{
    								    $msg=  "Card Type Empty or Mismatched";
    								}
    							}
    							else
    							{
    								$msg=  "Order already in processing Status";
    							}
    						}
    						else
    						{
    							$msg=  "Your Validation id could not be Verified";
    						}
    					}
    					else
    					{
    						$msg= "Your Paid Amount is Mismatched";
    					}	
    				}
    				else
    				{
    					$msg =  "Payment could not be verified for this order.";              		
    				}
    				echo $msg;
    			}
			}
			
			else
			{
			    echo "Invalid Status!";
			}
		}
		/// END

}
