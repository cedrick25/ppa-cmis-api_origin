<?php 
	
	class API_model extends CI_Model
	{

		private $carryOverKeep = false;
		private $ppisCarryOverQueue = array();
		private $manualLabel = '';
		private $manualDone = 0;
		private $manualTotal = 0;
		private $manualTable = 1;
		private $manualTables = 1;
		private $manualOfficeId = '';
		private $manualPpisMisses = 0;
		private $carryListOnly = false;
		private $carryInsertOnly = false;
		private $carryInsertRows = array();
		private $carryListed = array();
		private $carryPhase = 0;
		private $ppisCurlTimeout = 20;
		private $ppisRetryReady = false;

		public function __construct() {
	        header('Access-Control-Allow-Origin: *');
	    	header("Access-Control-Allow-Methods: GET, POST, OPTIONS, PUT, DELETE");
	    	parent::__construct();
			require_once APPPATH.'libraries/Carry_over_state.php';
		}

		function backup(){
			$fileName='db_backup.sql.zip';
			ini_set('memory_limit', '-1');
			ini_set('max_execution_time', '360');
		    // Load the DB utility class
		    $this->load->dbutil();
			  $prefs = array(
		                      // List of tables to omit from the backup
		        'format'        => 'txt',                       // gzip, zip, txt
		        'filename'      => 'db_backup.sql',              // File name - NEEDED ONLY WITH ZIP FILES
		        'add_drop'      => TRUE,                        // Whether to add DROP TABLE statements to backup file
		        'add_insert'    => TRUE,                        // Whether to add INSERT data to backup file
		        'newline'       => "\n"                         // Newline character used in backup file
		);
		    // Backup your entire database and assign it to a variable
		    $backup =& $this->dbutil->backup();
		   
		    // Load the file helper and write the file to your server
		    $this->load->helper('file');
		    write_file(FCPATH.'/downloads/'.$fileName, $backup);

		    // Load the download helper and send the file to your desktop
		    $this->load->helper('download');
		    force_download($fileName, $backup);
		}

		function full_restore(){

			#$fileName='db_backup.zip';
			ini_set('memory_limit', '-1');
		    // Load the DB utility class
		    $sql_contents = file_get_contents($_FILES['fileToUpload']['tmp_name']);
		    #var_dump($_FILES);
		    echo "LIST OF QUERIES BEING EXECUTED";
		    $sql_contents = explode(";", $sql_contents);

		    foreach($sql_contents as $query)
		    {

		        $pos = strpos($query,'ci_sessions');
		        var_dump($pos);
		        echo $query;
		        if($pos == false)
		        {
		            #$result = $this->db->query($query);
		        }
		        else
		        {
		            continue;
		        }

		    }
		}

		function generateSQL($table_name,$csv_data){
			$table_name = $table_name;
            $csv_data   = $csv_data;
            $csv_array    = explode("\n",$csv_data);
            $column_names = explode(",",$csv_array[0]);
 
            // Generate base query
            $base_query = "INSERT INTO `$table_name` (";
            $first      = true;
            foreach($column_names as $column_name)  
            {
                if(!$first)
                    $base_query .= ", ";    
                $column_name = trim($column_name);
                $base_query .= "`$column_name`";
                $first = false;
            }
            $base_query .= ") ";

            $last_data_row = count($csv_array) - 1;
            for($counter = 1; $counter < $last_data_row; $counter++)
            {
                $value_query = "VALUES (";
                $first = true;
                $data_row = explode(",",$csv_array[$counter]);
                $value_counter = 0;
                foreach($data_row as $data_value)   
                {
                    if(!$first)
                        $value_query .= ", ";   
                    $data_value = trim($data_value);
                    $value_query .= "'$data_value'";
                    $first = false;
                }
                $value_query .= ")";
        
                // Combine generated queries to generate final query
                $query = $base_query .$value_query .";";
            	return $query;
                
            }
		}

		function backupDate(){
			$start = $_POST['start'];
			$end = $_POST['end'];

			$fileName=$start."_".$end."_backup.sql";
			#echo $fileName;
			$this->load->dbutil();
			$this->load->library('zip');
			
			$query = $this->db->query("SELECT * FROM F5T1 WHERE Y_M  >= '".$start."' and Y_M <= '".$end."'");
			
			$result =  $this->dbutil->csv_from_result($query);
			#echo $result;
			$q = $this->generateSQL("F5T1",$result);
			#echo $q;

			$this->zip->add_data("F5T1.csv", $result);

			$query = $this->db->query("SELECT * FROM F5T2_ACTED WHERE Y_M  >= '".$start."' and Y_M <= '".$end."'");
			
			$result =  $this->dbutil->csv_from_result($query);

			$q =  $q ."\n". $this->generateSQL("F5T2_ACTED",$result);
			echo $q;
			#echo $result;
			$this->zip->add_data("F5T2_ACTED.csv", $result);

			$query = $this->db->query("SELECT * FROM F5T2_NOTACTED WHERE Y_M  >= '".$start."' and Y_M <= '".$end."'");

			
			$result =  $this->dbutil->csv_from_result($query);

			$q =  $q ."\n". $this->generateSQL("F5T2_ACTED",$result);

			
			#echo $result;
			$this->zip->add_data("F5T2_NOTACTED.csv", $result);

			$query = $this->db->query("SELECT * FROM F5T2_RCV WHERE Y_M  >= '".$start."' and Y_M <= '".$end."'");
			
			$result =  $this->dbutil->csv_from_result($query);

			$q =  $q ."\n". $this->generateSQL("F5T2_NOTACTED",$result);

			#echo $result;
			$this->zip->add_data("F5T2_RCV.csv", $result);

			$query = $this->db->query("SELECT * FROM F5T3 WHERE Y_M  >= '".$start."' and Y_M <= '".$end."'");
			
			$result =  $this->dbutil->csv_from_result($query);
			#echo $result;
			$q =  $q ."\n". $this->generateSQL("F5T2_RCV",$result);

			$this->zip->add_data("F5T3.csv", $result);

			$query = $this->db->query("SELECT * FROM F5T4 WHERE Y_M  >= '".$start."' and Y_M <= '".$end."'");
			
			$result =  $this->dbutil->csv_from_result($query);

			$q =  $q ."\n". $this->generateSQL("F5T4",$result);
			#echo $result;
			$this->zip->add_data("F5T4.csv", $result);

			$query = $this->db->query("SELECT * FROM F5T5 WHERE Y_M  >= '".$start."' and Y_M <= '".$end."'");
			
			$result =  $this->dbutil->csv_from_result($query);
			#echo $result;

			$q =  $q ."\n". $this->generateSQL("F5T5",$result);
			$this->zip->add_data("F5T5.csv", $result);

			$query = $this->db->query("SELECT * FROM F5T6_CMPLTD WHERE Y_M  >= '".$start."' and Y_M <= '".$end."'");
			
			$result =  $this->dbutil->csv_from_result($query);

			$q =  $q ."\n". $this->generateSQL("F5T6_CMPLTD",$result);
			#echo $result;
			$this->zip->add_data("F5T6_CMPLTD.csv", $result);

			$query = $this->db->query("SELECT * FROM F5T7 WHERE Y_M  >= '".$start."' and Y_M <= '".$end."'");
			
			$result =  $this->dbutil->csv_from_result($query);
			$q =  $q ."\n". $this->generateSQL("F5T7",$result);
			#echo $result;
			$this->zip->add_data("F5T7.csv", $result);

			$query = $this->db->query("SELECT * FROM F5T8 WHERE Y_M  >= '".$start."' and Y_M <= '".$end."'");
			
			$result =  $this->dbutil->csv_from_result($query);
			$q =  $q ."\n". $this->generateSQL("F5T8",$result);
			#echo $result;
			$this->zip->add_data("F5T8.csv", $result);

			$query = $this->db->query("SELECT * FROM F5T9 WHERE Y_M  >= '".$start."' and Y_M <= '".$end."'");
			
			$result =  $this->dbutil->csv_from_result($query);
			$q =  $q ."\n". $this->generateSQL("F5T9",$result);
			#echo $result;
			$this->zip->add_data("F5T9.csv", $result);

			$query = $this->db->query("SELECT * FROM F5T10 WHERE Y_M  >= '".$start."' and Y_M <= '".$end."'");
			
			$result =  $this->dbutil->csv_from_result($query);
			#echo $result;
			$this->zip->add_data("F5T10.csv", $result);
			$q =  $q ."\n". $this->generateSQL("F5T10",$result);

			$query = $this->db->query("SELECT * FROM F5T11 WHERE Y_M  >= '".$start."' and Y_M <= '".$end."'");
			
			$result =  $this->dbutil->csv_from_result($query);
			#echo $result;
			$this->zip->add_data("F5T11.csv", $result);
			$q =  $q ."\n". $this->generateSQL("F5T11",$result);
			$query = $this->db->query("SELECT * FROM F5T12 WHERE Y_M  >= '".$start."' and Y_M <= '".$end."'");
			
			$result =  $this->dbutil->csv_from_result($query);
			$this->zip->add_data("F5T12.csv", $result);
			$q =  $q ."\n". $this->generateSQL("F5T12",$result);
			#echo $result;
			#$this->zip->download("backup.zip");


			$this->load->helper('download');
			force_download($fileName, $q);
			/*ini_set('memory_limit', '-1');
		    // Load the DB utility class
		    $this->load->dbutil();

		    // Backup your entire database and assign it to a variable
		    $backup =& $this->dbutil->backup();

		    // Load the file helper and write the file to your server
		    $this->load->helper('file');
		    write_file(FCPATH.'/downloads/'.$fileName, $backup);

		    // Load the download helper and send the file to your desktop
		    $this->load->helper('download');
		    force_download($fileName, $backup);*/
		}
	

		public function getDatetime($payload){
			header('Content-Type: application/json');
			if(isset($payload->basehourly)){
				$d = date("Y-m-d H:");
				#$d = substr($d,0,-1);
				$d .= "00";
				$data = array(
							"date" => $d
							);
			}else if(isset($payload->nexthourly)){
				$d = date("Y-m-d H", strtotime("+1 hours"));

				$d .= ":00";
				$data = array(
							"date" => $d
							);
			}else if(isset($payload->nexthour)){
				$d = date("H", strtotime("+1 hours"));

				$d .= ":00";
				$data = array(
							"date" => $d
							);
			}else{
				$d = date("Y-m-d H:i", strtotime('-4 minutes'));
				$d = substr($d,0,-1);
				$d .= "0";
				$data = array(
							"date" => $d
							);
			}
			
			
			$response = array('status' => 'SUCCESS',
				 'message' => 'Retrieving Station Success', 
				 'payload' =>	$data,
				 'request' => $payload);
			return json_encode($response);
	
			
		}

		
		



		public function authenticate($payload){
			header('Content-Type: application/json');

			header('Access-Control-Allow-Origin: *');
	    	header("Access-Control-Allow-Methods: GET, POST");

	    	$referer = "";
	    	if(isset($_SERVER['HTTP_REFERER'])){
	    		$referer = parse_url($_SERVER['HTTP_REFERER']);
				$referer = $referer['host'];	
	    	}
	    	
	    	if($referer !== 'eppcmis.probation.gov.ph' && $referer !== '192.168.10.165' && $referer !== '192.168.1.36' && $referer !== '192.168.1.33'  && $referer !== '192.168.1.38'  && $referer !== '192.168.1.35' && $referer!=='192.168.100.3' && $referer!=='192.168.254.167' && $referer!=='192.168.1.112' && $referer!=='192.168.100.122' && $referer!=='192.168.1.109' && $referer!=='192.168.1.73' && $referer!=='192.168.1.184' && $referer!=='192.168.1.191' && $referer!=='192.168.100.14' && $referer!=='192.168.1.155' && $referer!=='192.168.1.108' && $referer!=='192.168.1.105' && $referer !== '192.168.100.4' && $referer !== '192.168.254.115' && $referer !== '192.168.1.224' && $referer !== '127.0.0.1' && $referer !== 'localhost' && $referer !== 'ks' && $referer !== '202.90.136.122'&& $referer !== '127.0.0.1'&& $referer !== '192.168.100.84' && $referer !== 'stg-eppcmis.probation.gov.ph' && $referer !== 'cmis.probation.gov.ph' && $referer !== 'rpxy.probation.gov.ph' && $referer !== '192.168.1.170'){
			    die('Unauthorized access');
			}

			if(!isset($payload->USERNAME) && !isset($payload->PASSWORD)){
				$response = array('status' => 'FAILED',
									  'message' => 'INVALID PARAMATERS');
					return json_encode($response);
			}

			$this->db->where(array('USER_NAME'=>$payload->USERNAME,'USER_PASS'=>md5($payload->PASSWORD) ));
		    $query = $this->db->get('USERS');

			if($query){
				if($query->num_rows() > 0){
					$user = $query->row();
						$response = array('status' => 'SUCCESS',
										 'message' => 'LOGIN SUCCESS',
										 'payload' => array("USER_ID"=>$user->USER_ID,
										 					"USER_LEVEL_ID" => $user->USER_LEVEL_ID,
										 					"USER_STATUS" => $user->USER_STATUS,
										 					"USER_NAME" => $user->USER_NAME,
										 					"USER_EMAIL" => $user->USER_EMAIL,
										 					"USER_FULLNAME" => $user->USER_FULLNAME,
										 					"USER_CONTACT" => $user->USER_CONTACT,
										 					"FIELD_OFFICE" => $user->FIELD_OFFICE)
										 		
										 );

						$p2 = (object)array( "created_by" => $user->USER_ID,
											"action" => "LOGGED IN",
											"module" => "AUTHENTICATION" );
						$this->Cmis_Feedback_model->AuditInsert($p2);

						$p3 = (object)array( "USER_ID" => $user->USER_ID,
											"USER_SESSION" => "1",
											);
						$this->UpdateUser($p3);

						if ((string) $user->USER_STATUS !== '0') {
							$this->load->library('cmis_file_token');
							$this->cmis_file_token->establish($user);
						}

						return json_encode($response);
				}else{
						$response = array('status' => 'FAILED',
										  'message' => 'USERNAME or PASSWORD Didn\'t Match!');
						return json_encode($response);
				}

				
			}else{
					$response = array('status' => 'ERROR',
									  'message' => 'ERROR LOGGING-IN');
					return json_encode($response);
			}	
		}



		public function authenticateSSO($payload){
			header('Content-Type: application/json');

			header('Access-Control-Allow-Origin: *');
	    	header("Access-Control-Allow-Methods: GET, POST");

	    	$referer = "";
	    	if(isset($_SERVER['HTTP_REFERER'])){
	    		$referer = parse_url($_SERVER['HTTP_REFERER']);
				$referer = $referer['host'];	
	    	}
	    	
	    	if($referer !== 'eppcmis.probation.gov.ph' && $referer !== '192.168.1.36'  && $referer !== '192.168.1.33'  && $referer !== '192.168.1.38'  && $referer !== '192.168.1.35' && $referer !== '192.168.100.3' && $referer!=='192.168.254.167' && $referer!=='192.168.1.112' && $referer!=='192.168.100.122' && $referer!=='192.168.1.109' && $referer!=='192.168.1.73' && $referer!=='192.168.1.33' && $referer!=='192.168.1.73' && $referer!=='192.168.1.184' && $referer!=='192.168.1.191' && $referer!=='192.168.100.14' && $referer!=='192.168.1.155' && $referer !== '192.168.254.115' && $referer !== '192.168.1.224' && $referer !== '127.0.0.1' && $referer !== 'localhost' && $referer !== 'ks' && $referer !== '202.90.136.122' && $referer !== 'stg-eppcmis.probation.gov.ph' && $referer !== 'cmis.probation.gov.ph' && $referer !== 'rpxy.probation.gov.ph' && $referer !== '192.168.1.170'){
			    die('Unauthorized access');
			}
	    	

			if(!isset($payload->key) ){
				$response = array('status' => 'FAILED',
									  'message' => 'INVALID PARAMATERS');
					return json_encode($response);
			}

			$key = $payload->key;
			$key_raw =explode(".", $key);
			$USER_EMAIL = base64_decode($key_raw[0]);
			$USER_PASS = base64_decode($key_raw[1]);

			// $this->db->where(array('USER_EMAIL'=>$USER_EMAIL,'USER_PASS'=>md5($USER_PASS) ));
			$this->db->where(array('USER_EMAIL'=>$USER_EMAIL));
		    $query = $this->db->get('USERS');

			if($query){
				if($query->num_rows() > 0){
					$user = $query->row();
						$response = array('status' => 'SUCCESS',
										 'message' => 'LOGIN SUCCESS',
										 'payload' => array("USER_ID"=>$user->USER_ID,
										 					"USER_LEVEL_ID" => $user->USER_LEVEL_ID,
										 					"USER_STATUS" => $user->USER_STATUS,
										 					"USER_NAME" => $user->USER_NAME,
										 					"USER_EMAIL" => $user->USER_EMAIL,
										 					"USER_CONTACT" => $user->USER_CONTACT,
										 					"USER_FULLNAME" => $user->USER_FULLNAME,
										 					"FIELD_OFFICE" => $user->FIELD_OFFICE)
										 		
										 );

						$p2 = (object)array( "created_by" => $user->USER_ID,
											"action" => "LOGGED IN",
											"module" => "AUTHENTICATION" );
						$this->Cmis_Feedback_model->AuditInsert($p2);
						

						$p3 = (object)array( "USER_ID" => $user->USER_ID,
											"USER_SESSION" => "1",
											);
						$this->UpdateUser($p3);

						if ((string) $user->USER_STATUS !== '0') {
							$this->load->library('cmis_file_token');
							$this->cmis_file_token->establish($user);
						}

						return json_encode($response);
				}else{
						$response = array('status' => 'FAILED',
										  'message' => 'USERNAME or PASSWORD Didn\'t Match!');
						return json_encode($response);
				}

				
			}else{
					$response = array('status' => 'ERROR',
									  'message' => 'ERROR LOGGING-IN');
					return json_encode($response);
			}	
		}



		public function getAllUserType($payload){
			header('Content-Type: application/json');

		    $query = $this->db->query("CALL getAllUserType(1)");

			if($query){
				if($query->num_rows() > 0){
					$data = $query->result();
						$response = array('status' => 'SUCCESS',
							 'message' => 'Retrieving User Tyle List Success', 
							 'payload' =>	$data);
					return json_encode($response);
				}else{
						$response = array('status' => 'ERROR',
							  'message' => 'Fail Retrieving User Tyle List');
					return json_encode($response);
			
				}
			}else{
					$response = array('status' => 'ERROR',
									  'message' => 'ERROR FETCHING RECORDS');
					return json_encode($response);
			}
		}

		public function getDeletedList($payload){
			header('Content-Type: application/json');
			$table = $payload->table;
		    $query = $this->db->query("SELECT * FROM ".$table." WHERE status = 0");

			if($query){
				if($query->num_rows() > 0){
					$data = $query->result();
						$response = array('status' => 'SUCCESS',
							 'message' => 'Retrieving getDeletedList Success', 
							 'payload' =>	$data);
					return json_encode($response);
				}else{
						$response = array('status' => 'ERROR',
							  'message' => 'Fail Retrieving getDeletedList List');
					return json_encode($response);
			
				}
			}else{
					$response = array('status' => 'ERROR',
									  'message' => 'ERROR FETCHING RECORDS');
					return json_encode($response);
			}
		}
		public function getAllForms($payload){
			header('Content-Type: application/json');
		    $query = $this->db->query("SELECT * FROM FORMS");

			if($query){
				if($query->num_rows() > 0){
					$data = $query->result();
						$response = array('status' => 'SUCCESS',
							 'message' => 'Retrieving getAllForms Success', 
							 'payload' =>	$data);
					return json_encode($response);
				}else{
						$response = array('status' => 'ERROR',
							  'message' => 'Fail Retrieving getAllForms List');
					return json_encode($response);
			
				}
			}else{
					$response = array('status' => 'ERROR',
									  'message' => 'ERROR FETCHING RECORDS');
					return json_encode($response);
			}
		}

		public function getFormByPage($payload){
			header('Content-Type: application/json');
			$form_page = "";
			if(isset($payload->form_page)){
				$form_page = $payload->form_page;
			}
			#echo "SELECT * FROM USER_LEVEL WHERE USER_LEVEL_ID = '".$USER_ID."'";
		    $query = $this->db->query("SELECT * FROM FORMS WHERE form_page = '".$form_page."'");
		    #echo $query;
			if($query){
				if($query->num_rows() > 0){
					$data = $query->row();
						$response = array('status' => 'SUCCESS',
							 'message' => 'Retrieving User Forms Success', 
							 'payload' =>	$data);
					return json_encode($response);
				}else{
						$response = array('status' => 'ERROR',
							  'message' => 'Fail Retrieving User Forms');
					return json_encode($response);
			
				}
			}else{
					$response = array('status' => 'ERROR',
									  'message' => 'ERROR FETCHING RECORDS');
					return json_encode($response);
			}
		}


		public function UpdateForm($payload){
			header('Content-Type: application/json');
			
			$update = array();
			if(isset($payload->form_CAPTION) && ($payload->form_CAPTION != "")){
				$update = array_merge($update,  array("form_CAPTION"=>$payload->form_CAPTION));
			}

			$this->db->reconnect();
			$this->db->where('form_ID',$payload->form_ID);
			if($this->db->update('FORMS', $update)){
				$response = array('status' => 'SUCCESS',
							 'message' => 'SUCCESSFULLY UPDATING FORMS'
							 );
				return json_encode($response);
			}else{
				$response = array('status' => 'ERROR',
							  'message' => 'FAILED FORMS STATION');
							  #'error_code' => mysqli_error($this->con));
				return json_encode($response);
			}
		}


		public function restoreDeleted($payload){
			header('Content-Type: application/json');
			$table = $payload->table;
		    $query = $this->db->query("UPDATE ".$table." SET status = 1 WHERE id = '".$payload->id."'");

			if($query){
				
				$response = array('status' => 'SUCCESS',
					 'message' => 'UPDATE Success');
					
			}else{
					$response = array('status' => 'ERROR',
									  'message' => 'ERROR FETCHING RECORDS');
					return json_encode($response);
			}
		}

		public function getAllUserTypes($payload){
			header('Content-Type: application/json');

		    $query = $this->db->query("SELECT * FROM USER_LEVEL");

			if($query){
				if($query->num_rows() > 0){
					$data = $query->result();
						$response = array('status' => 'SUCCESS',
							 'message' => 'Retrieving User Tyle List Success', 
							 'payload' =>	$data);
					return json_encode($response);
				}else{
						$response = array('status' => 'ERROR',
							  'message' => 'Fail Retrieving User Tyle List');
					return json_encode($response);
			
				}
			}else{
					$response = array('status' => 'ERROR',
									  'message' => 'ERROR FETCHING RECORDS');
					return json_encode($response);
			}
		}

		public function getAllUserTypeModules($payload){
			header('Content-Type: application/json');

		    $query = $this->db->query("Select * from USER_LEVEL_MODULES");

			if($query){
				if($query->num_rows() > 0){
					$data = $query->result();
						$response = array('status' => 'SUCCESS',
							 'message' => 'Retrieving User Tyle List Success', 
							 'payload' =>	$data);
					return json_encode($response);
				}else{
						$response = array('status' => 'ERROR',
							  'message' => 'Fail Retrieving User Tyle List');
					return json_encode($response);
			
				}
			}else{
					$response = array('status' => 'ERROR',
									  'message' => 'ERROR FETCHING RECORDS');
					return json_encode($response);
			}
		}

		public function getAllUserList($payload){
			header('Content-Type: application/json');
			$USER_ID = "";
			if(isset($payload->USER_ID)){
				$USER_ID = $payload->USER_ID;
			}
		    $query = $this->db->query("CALL getAllUserList('".$USER_ID."')");

			if($query){
				if($query->num_rows() > 1){
					$data = $query->result();
						$response = array('status' => 'SUCCESS',
							 'message' => 'Retrieving User List Success', 
							 'payload' =>	$data);
					return json_encode($response);
				}else if($query->num_rows() > 0){
					$data = $query->result();
						$response = array('status' => 'SUCCESS',
							 'message' => 'Retrieving User List Success', 
							 'payload' =>	$data);
					return json_encode($response);
				}else{
						$response = array('status' => 'ERROR',
							  'message' => 'Fail Retrieving User List');
					return json_encode($response);
			
				}
			}else{
					$response = array('status' => 'ERROR',
									  'message' => 'ERROR FETCHING RECORDS');
					return json_encode($response);
			}
		}

		public function getAuditTrail($payload){
			header('Content-Type: application/json');
			$USER_ID = "";
		    $query = $this->db->query("CALL getAuditTrail()");

			if($query){
				if($query->num_rows() >= 0){
					$data = $query->result();
						$response = array('status' => 'SUCCESS',
							 'message' => 'Retrieving User List Success', 
							 'payload' =>	$data);
					return json_encode($response);
				}else{
						$response = array('status' => 'ERROR',
							  'message' => 'Fail Retrieving User List');
					return json_encode($response);
			
				}
			}else{
					$response = array('status' => 'ERROR',
									  'message' => 'ERROR FETCHING RECORDS');
					return json_encode($response);
			}
		}

		public function getUserByID($payload){
			header('Content-Type: application/json');
			$USER_ID = "";
			if(isset($payload->USER_ID)){
				$USER_ID = $payload->USER_ID;
			}
		    $query = $this->db->query("CALL getAllUserList('".$USER_ID."')");

			if($query){
				if($query->num_rows() > 0){
					$data = $query->row();
						$response = array('status' => 'SUCCESS',
							 'message' => 'Retrieving User List Success', 
							 'payload' =>	$data);
					return json_encode($response);
				}else{
						$response = array('status' => 'ERROR',
							  'message' => 'Fail Retrieving User List');
					return json_encode($response);
			
				}
			}else{
					$response = array('status' => 'ERROR',
									  'message' => 'ERROR FETCHING RECORDS');
					return json_encode($response);
			}
		}


		public function getUserTypeByID($payload){
			header('Content-Type: application/json');
			$USER_ID = "";
			if(isset($payload->USER_ID)){
				$USER_ID = $payload->USER_ID;
			}
			#echo "SELECT * FROM USER_LEVEL WHERE USER_LEVEL_ID = '".$USER_ID."'";
		    $query = $this->db->query("SELECT * FROM USER_LEVEL WHERE USER_LEVEL_ID = '".$USER_ID."'");
		    #echo $query;
			if($query){
				if($query->num_rows() > 0){
					$data = $query->row();
						$response = array('status' => 'SUCCESS',
							 'message' => 'Retrieving User Level Success', 
							 'payload' =>	$data);
					return json_encode($response);
				}else{
						$response = array('status' => 'ERROR',
							  'message' => 'Fail Retrieving User Level');
					return json_encode($response);
			
				}
			}else{
					$response = array('status' => 'ERROR',
									  'message' => 'ERROR FETCHING RECORDS');
					return json_encode($response);
			}
		}

		public function getUserTypeByModulesByID($payload){
			header('Content-Type: application/json');
			$LEVEL_ID = "";
			if(isset($payload->LEVEL_ID)){
				$LEVEL_ID = $payload->LEVEL_ID;
			}
		    $query = $this->db->query("SELECT * FROM USER_LEVEL_RIGHTS WHERE USER_LEVEL_ID = '".$LEVEL_ID."'");
		    #echo $query;
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result();
						$response = array('status' => 'SUCCESS',
							 'message' => 'Retrieving getUserTypeByModulesByID Success', 
							 'payload' =>	$data);
					return json_encode($response);
				}else{
						$response = array('status' => 'ERROR',
							  'message' => 'Fail Retrieving User Level');
					return json_encode($response);
			
				}
			}else{
					$response = array('status' => 'ERROR',
									  'message' => 'ERROR FETCHING RECORDS');
					return json_encode($response);
			}
		}


		public function checkUserEmailExist($payload){
			header('Content-Type: application/json');
			
		    $query = $this->db->query("SELECT * FROM USERS WHERE USER_EMAIL = '".$payload->USER_EMAIL."'");
		    #echo $query;
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result();
						$response = array('status' => 'SUCCESS',
							 'message' => ' Success');
					return json_encode($response);
				}else{
						$response = array('status' => 'FAILED',
							  'message' => 'Fail');
					return json_encode($response);
			
				}
			}else{
					$response = array('status' => 'ERROR',
									  'message' => 'ERROR FETCHING RECORDS');
					return json_encode($response);
			}
		}

	

		public function AddUser($payload){
			header('Content-Type: application/json');

			$query = $this->db->query("SELECT * FROM USERS WHERE USER_EMAIL = '".$payload->USER_EMAIL."'");
		    #echo $query;
			if($query){
				if($query->num_rows() > 0){
						$response = array('status' => 'SUCCESS',
					 	'message' => ' Email exist');
					return json_encode($response);
				}else{
					$datenow = date("Y-m-d H:i:s");
					$data = array(	"USER_FULLNAME" => $payload->USER_FULLNAME,
									// "USER_FNAME" => $payload->USER_FNAME,
									
									// "USER_LNAME" => $payload->USER_LNAME,
									"USER_NAME" => $payload->USER_NAME,
									"USER_CONTACT" => $payload->USER_CONTACT,
									"USER_EMAIL" => $payload->USER_EMAIL,
									"USER_PASS" =>	md5($payload->USER_PASS),
									"USER_LEVEL_ID" => $payload->USER_LEVEL_ID,
									"FIELD_OFFICE" => $payload->FIELD_OFFICE,
									"USER_EXPIRY" => $payload->USER_EXPIRY,
									"CREATED_DATE" => $datenow,
									"CREATED_BY" => $payload->CREATED_BY,
									"USER_STATUS" => $payload->STATUS
									);

					if(isset($payload->USER_FNAME) && ($payload->USER_FNAME != "")){
						$data = array_merge($data,  array("USER_FNAME"=>$payload->USER_FNAME));
					}
					if(isset($payload->USER_MNAME) && ($payload->USER_MNAME != "")){
						$data = array_merge($data,  array("USER_MNAME"=>$payload->USER_MNAME));
					}
					if(isset($payload->USER_LNAME) && ($payload->USER_LNAME != "")){
						$data = array_merge($data,  array("USER_LNAME"=>$payload->USER_LNAME));
					}

					if($this->db->insert('USERS', $data)){
						$response = array('status' => 'SUCCESS',
										'message' => 'USER ADDED SUCCESSFULLY',
										 'USER_ID' =>  $this->db->insert_id()
										 );
						return json_encode($response);
					}else{
						$response = array('status' => 'ERROR',
										  'message' => 'FAILED ADDING USER');
						return json_encode($response);
					}
			
				}
			}else{
					$response = array('status' => 'ERROR',
									  'message' => 'ERROR FETCHING RECORDS');
					return json_encode($response);
			}
			
		}

		public function AddUserType($payload){
			header('Content-Type: application/json');

			$datenow = date("Y-m-d H:i:s");
			$data = array(	"USER_LEVEL_NAME" => $payload->USER_LEVEL_NAME,
							"STATUS" => $payload->USER_STATUS
							);
			

			if($this->db->insert('USER_LEVEL', $data)){
				$response = array('status' => 'SUCCESS',
								'message' => 'USER ADDED SUCCESSFULLY',
								'USER_ID' =>  $this->db->insert_id()
								 );
				$LEVEL_ID = $this->db->insert_id();
				$this->db->reconnect();
				$insert = array();
				foreach ($payload->checkbox as $key => $value) {
					#var_dump($value);

					 array_push($insert,  array("USER_LEVEL_ID"=>$LEVEL_ID,"ACCESS_RIGHTS"=>$value->STATUS,"USER_LEVEL_MODULE_ID"=>$value->USER_LEVEL_MODULE_ID));
					#$insert = array_merge($insert,  ));
				}
				$this->db->insert_batch('USER_LEVEL_RIGHTS', $insert);

				#var_dump($insert);


				return json_encode($response);
			}else{
				$response = array('status' => 'ERROR',
								  'message' => 'FAILED ADDING USER');
				return json_encode($response);
			}
		}

		public function UpdateUserType($payload){
			header('Content-Type: application/json');
			
			$update = array();
			if(isset($payload->STATUS) && ($payload->STATUS != "")){
				$update = array_merge($update,  array("STATUS"=>$payload->STATUS));
			}
			if(isset($payload->USER_LEVEL_NAME) && ($payload->USER_LEVEL_NAME != "")){
				$update = array_merge($update,  array("USER_LEVEL_NAME"=>$payload->USER_LEVEL_NAME));
			}

			
			$this->db->reconnect();
			$this->db->where('USER_LEVEL_ID',$payload->USER_LEVEL_ID);
			if($this->db->update('USER_LEVEL', $update)){
				$response = array('status' => 'SUCCESS',
							 'message' => 'SUCCESSFULLY UPDATING USER'
							 );

				$this->db->reconnect();
				$this->db->query("DELETE FROM USER_LEVEL_RIGHTS WHERE USER_LEVEL_ID='".$payload->USER_LEVEL_ID."'");
				$this->db->reconnect();
				$insert = array();
				foreach ($payload->checkbox as $key => $value) {
					#var_dump($value);

					 array_push($insert,  array("USER_LEVEL_ID"=>$payload->USER_LEVEL_ID,"ACCESS_RIGHTS"=>$value->STATUS,"USER_LEVEL_MODULE_ID"=>$value->USER_LEVEL_MODULE_ID));
					#$insert = array_merge($insert,  ));
				}
				$this->db->insert_batch('USER_LEVEL_RIGHTS', $insert);



				return json_encode($response);
			}else{
				$response = array('status' => 'ERROR',
							  'message' => 'FAILED USER STATION');
							  #'error_code' => mysqli_error($this->con));
				return json_encode($response);
			}
		}

		public function UpdateUserByEmail($payload){
			header('Content-Type: application/json');
			
			$update = array();
			if(isset($payload->USER_STATUS) && ($payload->USER_STATUS != "")){
				$update = array_merge($update,  array("USER_STATUS"=>$payload->USER_STATUS));
			}
			if(isset($payload->USER_FULLNAME) && ($payload->USER_FULLNAME != "")){
				$update = array_merge($update,  array("USER_FULLNAME"=>$payload->USER_FULLNAME));
			}
			if(isset($payload->USER_FNAME) && ($payload->USER_FNAME != "")){
				$update = array_merge($update,  array("USER_FNAME"=>$payload->USER_FNAME));
			}
			if(isset($payload->USER_MNAME) && ($payload->USER_MNAME != "")){
				$update = array_merge($update,  array("USER_MNAME"=>$payload->USER_MNAME));
			}
			if(isset($payload->USER_LNAME) && ($payload->USER_LNAME != "")){
				$update = array_merge($update,  array("USER_LNAME"=>$payload->USER_LNAME));
			}

			if(isset($payload->USER_CONTACT) && ($payload->USER_CONTACT != "")){
				$update = array_merge($update,  array("USER_CONTACT"=>$payload->USER_CONTACT));
			}


			if(isset($payload->USER_PASS) && ($payload->USER_PASS != "")){
				$update = array_merge($update,  array("USER_PASS"=>md5($payload->USER_PASS)));
			}

			if(isset($payload->USER_LEVEL_ID) && ($payload->USER_LEVEL_ID != "")){
				$update = array_merge($update,  array("USER_LEVEL_ID"=>$payload->USER_LEVEL_ID));
			}

			if(isset($payload->FIELD_OFFICE) && ($payload->FIELD_OFFICE != "")){
				$update = array_merge($update,  array("FIELD_OFFICE"=>$payload->FIELD_OFFICE));
			}

			$this->db->reconnect();
			$this->db->where('USER_EMAIL',$payload->USER_EMAIL);
			if($this->db->update('USERS', $update)){
				$response = array('status' => 'SUCCESS',
							 'message' => 'SUCCESSFULLY UPDATING USER'
							 );
				return json_encode($response);
			}else{
				$response = array('status' => 'ERROR',
							  'message' => 'FAILED USER STATION');
							  #'error_code' => mysqli_error($this->con));
				return json_encode($response);
			}
		}

		public function UpdateUser($payload){
			header('Content-Type: application/json');
			
			$update = array();
			if(isset($payload->USER_STATUS) && ($payload->USER_STATUS != "")){
				$update = array_merge($update,  array("USER_STATUS"=>$payload->USER_STATUS));
			}
			if(isset($payload->USER_ID) && ($payload->USER_ID != "")){
				$update = array_merge($update,  array("USER_ID"=>$payload->USER_ID));
			}

			if(isset($payload->USER_NAME) && ($payload->USER_NAME != "")){
				$update = array_merge($update,  array("USER_NAME"=>$payload->USER_NAME));
			}

			if(isset($payload->USER_FULLNAME) && ($payload->USER_FULLNAME != "")){
				$update = array_merge($update,  array("USER_FULLNAME"=>$payload->USER_FULLNAME));
			}

			if(isset($payload->USER_CONTACT) && ($payload->USER_CONTACT != "")){
				$update = array_merge($update,  array("USER_CONTACT"=>$payload->USER_CONTACT));
			}

			if(isset($payload->USER_EMAIL) && ($payload->USER_EMAIL != "")){
				$update = array_merge($update,  array("USER_EMAIL"=>$payload->USER_EMAIL));
			}

			if(isset($payload->USER_PASS) && ($payload->USER_PASS != "")){
				$update = array_merge($update,  array("USER_PASS"=>md5($payload->USER_PASS)));
			}

			if(isset($payload->USER_LEVEL_ID) && ($payload->USER_LEVEL_ID != "")){
				$update = array_merge($update,  array("USER_LEVEL_ID"=>$payload->USER_LEVEL_ID));
			}

			if(isset($payload->FIELD_OFFICE) && ($payload->FIELD_OFFICE != "")){
				$update = array_merge($update,  array("FIELD_OFFICE"=>$payload->FIELD_OFFICE));
			}
			if(isset($payload->USER_SESSION) && ($payload->USER_SESSION != "")){
				$update = array_merge($update,  array("USER_SESSION"=>$payload->USER_SESSION));
			}

			$this->db->reconnect();
			$this->db->where('USER_ID',$payload->USER_ID);
			if($this->db->update('USERS', $update)){
				$response = array('status' => 'SUCCESS',
							 'message' => 'SUCCESSFULLY UPDATING USER'
							 );
				return json_encode($response);
			}else{
				$response = array('status' => 'ERROR',
							  'message' => 'FAILED USER STATION');
							  #'error_code' => mysqli_error($this->con));
				return json_encode($response);
			}
		}


		public function doLogout($payload){
			header('Content-Type: application/json');
			
			$update = array();
			
			$update = array_merge($update,  array("USER_SESSION"=>"0"));
			
			$this->db->reconnect();
			$this->db->where('USER_EMAIL',$payload->USER_EMAIL);
			if($this->db->update('USERS', $update)){
				$response = array('status' => 'SUCCESS',
							 'message' => 'SUCCESSFULLY UPDATING USER'
							 );
				return json_encode($response);
			}else{
				$response = array('status' => 'ERROR',
							  'message' => 'FAILED USER STATION');
							  #'error_code' => mysqli_error($this->con));
				return json_encode($response);
			}
		}
		public function isActive($payload){
			$query = $this->db->query("SELECT * FROM USERS WHERE USER_ID = '".$payload->USER_ID."' and USER_SESSION='1'");
		    #echo $query;
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result();
						$response = array('status' => 'SUCCESS',
							 'message' => ' Success');
					return json_encode($response);
				}else{
						$response = array('status' => 'FAILED',
							  'message' => 'Fail');
					return json_encode($response);
			
				}
			}else{
					$response = array('status' => 'ERROR',
									  'message' => 'ERROR FETCHING RECORDS');
					return json_encode($response);
			}
		}


		public function caseload_reports($payload)
		{
			if($payload != null)
			{
				switch ($payload->method) {
					case 'view_caseload':
						$query = $this->db->query("SELECT * FROM caseload_reports WHERE created_by = '".$payload->user_id."'");
						if($query){
							if($query->num_rows() > 0){
								$data = $query->result();
									$response = array('status' => 'SUCCESS',
										 'message' => 'Retrieving view_caseload Success', 
										 'payload' =>	$data);
								return json_encode($response);
							}else{
									$response = array('status' => 'ERROR',
										  'message' => 'Fail Retrieving view_caseload Level');
								return json_encode($response);
						
							}
						}else{
								$response = array('status' => 'ERROR',
												  'message' => 'ERROR FETCHING RECORDS');
								return json_encode($response);
						}
						break;
					case 'fwd_caseload':
						$query = $this->db->query("SELECT cr.*, crf.*, u.USER_FULLNAME, u.FIELD_OFFICE FROM caseload_report_forwarding crf, caseload_reports cr, USERS u

							WHERE crf.forwarded_by = '".$payload->user_id."' and crf.report_id = cr.report_id and crf.forwarded_to = u.USER_ID");
						if($query){
							if($query->num_rows() > 0){
								$data = $query->result();
									$response = array('status' => 'SUCCESS',
										 'message' => 'Retrieving view_caseload Success', 
										 'payload' =>	$data);
								return json_encode($response);
							}else{
									$response = array('status' => 'ERROR',
										  'message' => 'Fail Retrieving view_caseload Level');
								return json_encode($response);
						
							}
						}else{
								$response = array('status' => 'ERROR',
												  'message' => 'ERROR FETCHING RECORDS');
								return json_encode($response);
						}
						break;
					case 'rcv_caseload':
						$query = $this->db->query("SELECT cr.*, crf.*, u.USER_FULLNAME, u.FIELD_OFFICE  FROM caseload_report_forwarding crf, caseload_reports cr, USERS u
							WHERE crf.forwarded_to = '".$payload->user_id."' and crf.report_id = cr.report_id   and crf.forwarded_by = u.USER_ID");
						if($query){
							if($query->num_rows() > 0){
								$data = $query->result();
									$response = array('status' => 'SUCCESS',
										 'message' => 'Retrieving view_caseload Success', 
										 'payload' =>	$data);
								return json_encode($response);
							}else{
									$response = array('status' => 'ERROR',
										  'message' => 'Fail Retrieving view_caseload Level');
								return json_encode($response);
						
							}
						}else{
								$response = array('status' => 'ERROR',
												  'message' => 'ERROR FETCHING RECORDS');
								return json_encode($response);
						}
						break;
					case 'fwd':
							$datenow = date("Y-m-d H:i:s");
							$data = array(	"report_id" => $payload->report_id,
											"forwarded_by" => $payload->forwarded_by,
											"forwarded_to" => $payload->forwarded_to,
											"forwarded_date" => $datenow,
											"status" => '1'
											);
							

							if($this->db->insert('caseload_report_forwarding', $data)){
								$response = array('status' => 'SUCCESS',
												'message' => 'REPORTS ADDED SUCCESSFULLY',
												'USER_ID' =>  $this->db->insert_id()
												 );
							}else{
								$response = array('status' => 'ERROR',
												'message' => 'REPORTS ADDED FAILED',
												 );
							}
						break;
					case 'insert':
							$datenow = date("Y-m-d H:i:s");
							$data = array(	"report_name" => $payload->report_name,
											"report_YM" => $payload->report_YM,
											"report_field" => $payload->report_field,
											"report_content" => $payload->report_content,
											"report_status" => $payload->report_status,
											"created_by" => $payload->created_by,
											"created_date" => $datenow
											);
							

							if($this->db->insert('caseload_reports', $data)){
								$response = array('status' => 'SUCCESS',
												'message' => 'REPORTS ADDED SUCCESSFULLY',
												'USER_ID' =>  $this->db->insert_id()
												 );
							}else{
								$response = array('status' => 'ERROR',
												'message' => 'REPORTS ADDED FAILED',
												 );
							}
						break;
					case 'update_caseload':
						break;
					case 'view_single': 
						$query = $this->db->query("SELECT * FROM caseload_reports WHERE report_id = '".$payload->id."'");
							if($query){
								if($query->num_rows() > 0){
									$data = $query->row();
										$response = array('status' => 'SUCCESS',
											 'message' => 'Retrieving view_caseload Success', 
											 'payload' =>	$data);
									return json_encode($response);
								}else{
										$response = array('status' => 'ERROR',
											  'message' => 'Fail Retrieving view_caseload Level');
									return json_encode($response);
							
								}
							}else{
									$response = array('status' => 'ERROR',
													  'message' => 'ERROR FETCHING RECORDS');
									return json_encode($response);
							}
						break;
				}
			}else
			{
				$response = array(
					'status' => 'ERROR',
					'message' => 'PLEASE CHECK YOUR DATA!'
				);
			}
			return json_encode($response);
		}

		public function migrate_f21($payload)
		{
			$field_office = $_GET['field'];
			$Y_M = $_GET['date'];
			$datenow = date("Y-m-d H:i:s");

			//@F21


			//F21 T1-T2 -> T1
			echo "\n\nTransferring to F21 T1 Started....";

			$query = $this->db->query("SELECT * FROM F21T1 WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' and status = '1'");

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}



			$query = $this->db->query("SELECT *, petitioner_name as `petitioner`, received_date as `date_rcv`, investigating_officer_name as `investigating_officer`  FROM F21T2_RCV WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' and status = '1'");

			
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}


			#var_dump($array1);


			$query = $this->db->query("SELECT * FROM F21T2_ACTED WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' and status = '1'");

			$array2 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array2, $value);
					}
					
				}
			}
			#var_dump($array2);
			$result = $this->check_diff_multi($array1, $array2);
			#var_dump($result);
			foreach($result as $key => $value){
				$this->db->reconnect();
				$query_check = $this->db->query("SELECT docket_no FROM F21T1 WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."'");

				
				if($query_check){
					if($query_check->num_rows() > 0){
						echo "\n".$value['docket_no']." ALREADY EXISTS...";
					}else{
						//INSERT
						echo "\nINSERTING ".$value['docket_no']."...";
						$this->db->reconnect();
						$sql = "INSERT INTO F21T1 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', petitioner = '".$value['petitioner']."', date_rcv = '".$value['date_rcv'] ."' , investigating_officer='".$value['investigating_officer']."', status=1,source=2,created_by=0";
						// echo $sql;
						$query_insert = $this->db->query($sql);
						$this->releaseDb();


					}
				}
			}
			echo "\n\nTransferring to F21 T1 Done....";





			//F21 T3 & T4-> T3
			echo "\n\nTransferring to F21 T3 Started....";

			$query = $this->db->query("SELECT * FROM F21T3 WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' and status = '1'");

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}

			$query = $this->db->query("SELECT * FROM F21T2_ACTED WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' and status = '1'");

			
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}



			$query = $this->db->query("SELECT * FROM F21T4 WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' and status = '1'");

			$array2 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array2, $value);
					}
					
				}
			}
			#var_dump($array2);
			$result = $this->check_diff_multi($array1, $array2);
			#var_dump($result);
			foreach($result as $key => $value){
				$this->db->reconnect();
				$query_check = $this->db->query("SELECT docket_no FROM F21T3 WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and status = '1' and Y_M = '".$date_transfer."'");

				
				if($query_check){
					if($query_check->num_rows() > 0){
						echo "\n".$value['docket_no']." ALREADY EXISTS...";
					}else{
						//INSERT
						echo "\nINSERTING ".$value['docket_no']."...";
						$this->db->reconnect();
						// $sql = "INSERT INTO F21T3 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', petitioner = '".$value['petitioner']."', psir_rec = '".$value['psir_rec'] ."' ,psir_date = '".$value['psir_date'] ."' ,manifest = '".$value['manifest'] ."' , investigating_officer='".$value['investigating_officer']."', status=1,source=2,created_by=0";
						// echo $sql;
						$sql = "INSERT INTO F21T3 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."',psir_date = '".$value['psir_date']."'";

						if (isset($value['petitioner'])) {
						    $sql .= ", petitioner = '".$value['petitioner']."'";
						}

						if (isset($value['psir_rec'])) {
						    $sql .= ", psir_rec = '".$value['psir_rec']."'";
						}

						if (isset($value['manifest'])) {
						    $sql .= ", manifest = '".$value['manifest']."'";
						}

						if (isset($value['investigating_officer'])) {
						    $sql .= ", investigating_officer = '".$value['investigating_officer']."'";
						}

						$sql .= ", status = 1, source = 2, created_by = 0";
						// echo $sql;

						$query_insert = $this->db->query($sql);
						$this->releaseDb();


					}
				}
			}
			echo "\n\nTransferring to F21 T3 Done....";



			echo "\n\nTransferring to F21 T5 Started....";

			$query = $this->db->query("SELECT * FROM F21T5 WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}

			$query = $this->db->query("SELECT * FROM F21T6_RCV WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}



			$query = $this->db->query("SELECT * FROM F21T6_CMPLTD WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

			$array2 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array2, $value);
					}
					
				}
			}
			#var_dump($array2);
			$result = $this->check_diff_multi($array1, $array2);
			#var_dump($result);
			foreach($result as $key => $value){
				$this->db->reconnect();
				$query_check = $this->db->query("SELECT docket_no FROM F21T5 WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."'");

				
				if($query_check){
					if($query_check->num_rows() > 0){
						echo "\n".$value['docket_no']." ALREADY EXISTS...";
					}else{
						//INSERT
						echo "\nINSERTING ".$value['docket_no']."...";
						$this->db->reconnect();
						$sql = "INSERT INTO F21T5 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', petitioner = '".$value['petitioner']."', referring_office = '".$value['referring_office'] ."' ,received_date = '".$value['received_date'] ."' ,reasons = '".$value['reasons'] ."' , investigating_officer='".$value['investigating_officer']."', status=1,source=2,created_by=0";
						// echo $sql;
						$query_insert = $this->db->query($sql);
						// echo $query_insert;
						$this->releaseDb();


					}
				}
			}
			echo "\n\nTransferring to F21 T5 Done....";

			


			echo "\n\nTransferring to F21 T7 Pardon Started....";

			$query = $this->db->query("SELECT * FROM F21T7_PARDON WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}

			$query = $this->db->query("SELECT * FROM F21T8_PARDON WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}



			$query = $this->db->query("SELECT * FROM F21T11_PARDON WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

			$array2 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array2, $value);
					}
					
				}
			}

			$query = $this->db->query("SELECT * FROM F21T13_PARDON WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

			//$array2 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array2, $value);
					}
					
				}
			}


			#var_dump($array2);
			$result = $this->check_diff_multi($array1, $array2);
			// var_dump($result);
			foreach($result as $key => $value){
				$this->db->reconnect();
				$query_check = $this->db->query("SELECT docket_no FROM F21T7_PARDON WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and status = '1' and Y_M = '".$date_transfer."'");

				
				if($query_check){
					if($query_check->num_rows() > 0){
						echo "\n".$value['docket_no']." ALREADY EXISTS...";
					}else{
						//INSERT
						echo "\nINSERTING ".$value['docket_no']."...";
						$this->db->reconnect();
						$sql = "INSERT INTO F21T7_PARDON SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', probationer = '".$value['probationer']."', case_classification = '".$value['case_classification'] ."' ,received_date = '".$value['received_date'] ."' ,probation_start = '".$value['probation_start'] ."' , probation_end = '".$value['probation_end'] ."' , supervising_officer='".$value['supervising_officer']."', status=1,source=2,created_by=0";
						// echo $sql;
						$query_insert = $this->db->query($sql);
						$this->releaseDb();

					}
				}
			}
			echo "\n\nTransferring to F21 T7 PARDON Done....";

			echo "\n\nTransferring to F21 T7 PAROL Started....";

			$query = $this->db->query("SELECT * FROM F21T7_PAROL WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}

			$query = $this->db->query("SELECT * FROM F21T8_PAROL WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}

			$query = $this->db->query("SELECT * FROM F21T11_PAROL WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

			$array2 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array2, $value);
					}
					
				}
			}
			$query = $this->db->query("SELECT * FROM F21T13_PAROL WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

			//$array2 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array2, $value);
					}
					
				}
			}

			#var_dump($array2);
			$result = $this->check_diff_multi($array1, $array2);
			#var_dump($result);
			foreach($result as $key => $value){
				$this->db->reconnect();
				$query_check = $this->db->query("SELECT docket_no FROM F21T7_PAROL WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."'");

				
				if($query_check){
					if($query_check->num_rows() > 0){
						echo "\n".$value['docket_no']." ALREADY EXISTS...";
					}else{
						//INSERT
						echo "\nINSERTING ".$value['docket_no']."...";
						$this->db->reconnect();
						$sql = "INSERT INTO F21T7_PAROL SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', probationer = '".$value['probationer']."', case_classification = '".$value['case_classification'] ."' ,received_date = '".$value['received_date'] ."' ,probation_start = '".$value['probation_start'] ."' , probation_end = '".$value['probation_end'] ."' , supervising_officer='".$value['supervising_officer']."', status=1,source=2,created_by=0";
						// echo $sql;
						$query_insert = $this->db->query($sql);
						$this->releaseDb();

					}
				}
			}
			echo "\n\nTransferring to F21 T7 PAROL Done....";


			echo "\n\nTransferring to F21 T10 PAROL Started....";

			$query = $this->db->query("SELECT * FROM F21T10_PAROL WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}

			$query = $this->db->query("SELECT *, disposed_decision as `submitted_decision`,disposed_date as `submitted_date` FROM F21T9_PAROL WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
				}
			}

			$query = $this->db->query("SELECT * FROM F21T11_PAROL WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

			$array2 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array2, $value);
					}
					
				}
			}
			#var_dump($array2);
			$result = $this->check_diff_multi($array1, $array2);
			#var_dump($result);
			foreach($result as $key => $value){
				$this->db->reconnect();
				$query_check = $this->db->query("SELECT docket_no FROM F21T10_PAROL WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."'");

				
				if($query_check){
					if($query_check->num_rows() > 0){
						echo "\n".$value['docket_no']." ALREADY EXISTS...";
					}else{
						//INSERT
						echo "\nINSERTING ".$value['docket_no']."...";
						$this->db->reconnect();
						$sql = "INSERT INTO F21T10_PAROL SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', probationer = '".$value['probationer']."', submitted_decision = '".$value['submitted_decision'] ."' ,submitted_date = '".$value['submitted_date'] ."' , supervising_officer='".$value['supervising_officer']."', status=1,source=2,created_by=0";
						// echo $sql;
						$query_insert = $this->db->query($sql);
						$this->releaseDb();


					}
				}
			}
			echo "\n\nTransferring to F21 T10 PAROL Done....";

			echo "\n\nTransferring to F21 T10 PARDON Started....";

			$query = $this->db->query("SELECT * FROM F21T10_PARDON WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}

			
			$query = $this->db->query("SELECT *, disposed_decision as `submitted_decision`,disposed_date as `submitted_date` FROM F21T9_PARDON WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
				}
			}


			$query = $this->db->query("SELECT * FROM F21T11_PARDON WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

			$array2 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array2, $value);
					}
					
				}
			}
			#var_dump($array2);
			$result = $this->check_diff_multi($array1, $array2);
			#var_dump($result);
			foreach($result as $key => $value){
				$this->db->reconnect();
				$query_check = $this->db->query("SELECT docket_no FROM F21T10_PARDON WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."'");

				
				if($query_check){
					if($query_check->num_rows() > 0){
						echo "\n".$value['docket_no']." ALREADY EXISTS...";
					}else{
						//INSERT
						echo "\nINSERTING ".$value['docket_no']."...";
						$this->db->reconnect();
						$sql = "INSERT INTO F21T10_PARDON SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', probationer = '".$value['probationer']."', submitted_decision = '".$value['submitted_decision'] ."' ,submitted_date = '".$value['submitted_date'] ."' , supervising_officer='".$value['supervising_officer']."', status=1,source=2,created_by=0";
						// echo $sql;
						$query_insert = $this->db->query($sql);
						$this->releaseDb();


					}
				}
			}
			echo "\n\nTransferring to F21 T10 PARDON Done....";


			echo "\n\nTransferring to F21 T12 PAROL Started....";

			$query = $this->db->query("SELECT * FROM F21T12_PAROL WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}


			$query = $this->db->query("SELECT * FROM F21T13_PAROL WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

			$array2 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array2, $value);
					}
					
				}
			}
			#var_dump($array2);
			$result = $this->check_diff_multi($array1, $array2);
			#var_dump($result);
			foreach($result as $key => $value){
				$this->db->reconnect();
				$query_check = $this->db->query("SELECT docket_no FROM F21T12_PAROL WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."'");

				
				if($query_check){
					if($query_check->num_rows() > 0){
						echo "\n".$value['docket_no']." ALREADY EXISTS...";
					}else{
						//INSERT
						echo "\nINSERTING ".$value['docket_no']."...";
						$this->db->reconnect();
						$sql = "INSERT INTO F21T12_PAROL SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', probationer = '".$value['probationer']."', submitted_decision = '".$value['submitted_decision'] ."' ,submitted_date = '".$value['submitted_date'] ."' , supervising_officer='".$value['supervising_officer']."', status=1,source=2,created_by=0";
						// echo $sql;
						$query_insert = $this->db->query($sql);
						$this->releaseDb();


					}
				}
			}
			echo "\n\nTransferring to F21 T12 PAROL Done....";


			echo "\n\nTransferring to F21 T12 PARDON Started....";

			$query = $this->db->query("SELECT * FROM F21T12_PARDON WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}


			$query = $this->db->query("SELECT * FROM F21T13_PARDON WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

			$array2 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array2, $value);
					}
					
				}
			}
			#var_dump($array2);
			$result = $this->check_diff_multi($array1, $array2);
			#var_dump($result);
			foreach($result as $key => $value){
				$this->db->reconnect();
				$query_check = $this->db->query("SELECT docket_no FROM F21T12_PARDON WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."'");

				
				if($query_check){
					if($query_check->num_rows() > 0){
						echo "\n".$value['docket_no']." ALREADY EXISTS...";
					}else{
						//INSERT
						echo "\nINSERTING ".$value['docket_no']."...";
						$this->db->reconnect();
						$sql = "INSERT INTO F21T12_PARDON SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', probationer = '".$value['probationer']."', submitted_decision = '".$value['submitted_decision'] ."' ,submitted_date = '".$value['submitted_date'] ."' , supervising_officer='".$value['supervising_officer']."', status=1,source=2,created_by=0";
						// echo $sql;
						$query_insert = $this->db->query($sql);
						$this->releaseDb();


					}
				}
			}
			echo "\n\nTransferring to F21 T12 PARDON Done....";


			echo "\n\nTransferring to F21 T14 PAROL Started....";

			$sql = "SELECT * FROM F21T14_PAROL WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'";
			#echo "\n".$sql;
			$query = $this->db->query($sql);

			$array1 = array();
			if($query){
				#echo $query->num_rows();
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}

			$sql = "SELECT * FROM F21T15_RCV_PAROL WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'";
			#echo "\n".$sql;
			$query = $this->db->query($sql);

			#$array1 = array();
			if($query){
				#echo $query->num_rows();
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}

			$sql = "SELECT * FROM F21T15_TERM_PAROL WHERE field_office = '".$field_office."' and  status = '1' and Y_M = '".$Y_M."'";
			#echo "\n".$sql;
			$query = $this->db->query($sql);

			$array2 = array();
			if($query){
				#echo $query->num_rows();
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array2, $value);
					}
					
				}
			}
			#var_dump($array2);
			$result = $this->check_diff_multi($array1, $array2);
			#var_dump($result);
			foreach($result as $key => $value){
				$this->db->reconnect();
				$sql = "SELECT docket_no FROM F21T14_PAROL WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."'";
				#echo "\n".$sql;
				$query_check = $this->db->query($sql);

				
				if($query_check){
					#echo $query_check->num_rows();

					if($query_check->num_rows() > 0){
						echo "\n".$value['docket_no']." ALREADY EXISTS...";
					}else{
						//INSERT
						echo "\nINSERTING ".$value['docket_no']."...";
						$this->db->reconnect();
						// $sql = "INSERT INTO F21T14_PAROL SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', probationer = '".$value['probationer']."', referral_office = '".$value['referral_office'] ."' ,received_date = '".$value['received_date'] ."' , case_classification = '".$value['case_classification'] ."' , supervising_officer='".$value['supervising_officer']."', ". (isset($value['reasons']) ? "reasons='".$value['reasons']."" : "")."', status=1,source=2,created_by=0";
						
						$sql = "INSERT INTO F21T14_PAROL SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', probationer = '".$value['probationer']."', referral_office = '".$value['referral_office'] ."' ,received_date = '".$value['received_date'] ."' , case_classification = '".$value['case_classification'] ."' , supervising_officer='".$value['supervising_officer']."'";

						if (isset($value['reasons'])) {
						    $sql .= ", reasons = '".$value['reasons']."'";
						}

						$sql .= ", status = 1, source = 2, created_by = 0";
						// echo $sql;
						$query_insert = $this->db->query($sql);
						$this->releaseDb();


					}
				}
			}
			echo "\n\nTransferring to F21 T14 PAROL Done....";

			echo "\n\nTransferring to F21 T14 PARDON Started....";

			$query = $this->db->query("SELECT * FROM F21T14_PARDON WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}

			$query = $this->db->query("SELECT * FROM F21T15_RCV_PARDON WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

			#$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}


			$query = $this->db->query("SELECT * FROM F21T15_TERM_PARDON WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

			$array2 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array2, $value);
					}
					
				}
			}
			#var_dump($array2);
			$result = $this->check_diff_multi($array1, $array2);
			#var_dump($result);
			foreach($result as $key => $value){
				$this->db->reconnect();
				$query_check = $this->db->query("SELECT docket_no FROM F21T14_PARDON WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."'");

				
				if($query_check){
					if($query_check->num_rows() > 0){
						echo "\n".$value['docket_no']." ALREADY EXISTS...";
					}else{
						//INSERT
						echo "\nINSERTING ".$value['docket_no']."...";
						$this->db->reconnect();
						$sql = "INSERT INTO F21T14_PARDON SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', probationer = '".$value['probationer']."', referral_office = '".$value['referral_office'] ."' ,received_date = '".$value['received_date'] ."' , case_classification = '".$value['case_classification'] ."' , supervising_officer='".$value['supervising_officer']."', status=1,source=2,created_by=0";
						// echo $sql;
						$query_insert = $this->db->query($sql);
						$this->releaseDb();


					}
				}
			}
			echo "\n\nTransferring to F21 T14 PARDON Done....";

		}
		public function migrate_f5($payload)
		{
			// $field_office = $_GET['field'];
			// $Y_M = $_GET['date'];
			// $datenow = date("Y-m-d H:i:s");
			$field_office = $payload->field_office;
			$Y_M = $payload->Y_M;
			$datenow = date("Y-m-d H:i:s");

			// echo "\nTransferring to F5 T1 Started....";
			//F5 T2 (INSERT TO T1)
			$query = $this->db->query("SELECT docket_no,petitioner_name as `petitioner`,received_date as `date_rcv`,investigating_officer_name as `investigating_officer`,field_office FROM F5T2_RCV WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1");

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}

			$this->db->reconnect();
			$query = $this->db->query("SELECT docket_no,petitioner,date_rcv,investigating_officer,field_office FROM F5T1 WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1");

			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}

			// var_dump($array1);
			// exit();
			$this->db->reconnect();
			//F5 T2 (INSERT TO T1)
			$query = $this->db->query("SELECT docket_no,petitioner_name as `petitioner` FROM F5T2_ACTED WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1");

			$array2 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array2, $value);
					}
					
				}
			}
			$this->db->reconnect();
			$query = $this->db->query("SELECT docket_no,petitioner_name as `petitioner` FROM F5T2_NOTACTED WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1");

			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array2, $value);
					}
					
				}
			}
			#var_dump($array2);

			$result = $this->check_diff_multi($array1, $array2);
			
			$curr_date = strtotime(date($Y_M."-01"));
			#echo $curr_date;
			$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
			echo "\nTransferring to date: ".$date_transfer."\n";

			#var_dump($result);

			foreach($result as $key => $value){
				$this->db->reconnect();
				$query_check = $this->db->query("SELECT docket_no FROM F5T1 WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."'");

				if($query_check){
					if($query_check->num_rows() > 0){
						echo "\n".$value['docket_no']." ALREADY EXISTS...";
					}else{
						//INSERT
						echo "\nINSERTING ".$value['docket_no']."...";

						$this->db->reconnect();
						// $sql = "INSERT INTO F5T1 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', petitioner = '".$value['petitioner']."',docket_no='".$value['docket_no']."', date_rcv = '".$value['date_rcv'] ."' , investigating_officer='".$value['investigating_officer']."', status=1,source=2,created_by=0";
						// #echo $sql;
						// $query_insert = $this->db->query($sql);
						
						$sql = "INSERT INTO F5T1 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', date_rcv = '".$value['date_rcv']."'";

						$optionalFields = [
						    'petitioner',
						    'investigating_officer'
						];

						foreach ($optionalFields as $field) {
						    if (isset($value[$field])) {
						        $sql .= ", $field = '".$value[$field]."'";
						    }
						}

						$sql .= ", status = 1, source = 2, created_by = 0";
						// echo $sql;
						$query_insert = $this->db->query($sql);
						$this->releaseDb();

					}
				}
			}
			echo "\n\nTransferring to F5 T1 Done....";


			//F5 T2 ACTED to T3
			echo "\n\nTransferring from F5 T2 Acted to F5 T3 Started....";

			$query = $this->db->query("SELECT * FROM F5T2_ACTED WHERE field_office = '".$field_office."' and transfer_date is NULL and Y_M = '".$Y_M."' AND status = 1");

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}
			foreach($array1 as $key => $value){
				
				$this->db->reconnect();
				$query_check = $this->db->query("SELECT docket_no FROM F5T3 WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."'");

				
				if($query_check){
					if($query_check->num_rows() > 0){
						echo "\n".$value['docket_no']." ALREADY EXISTS...";
					}else{


						$this->db->reconnect();
						$query_check2 = $this->db->query("SELECT docket_no FROM F5T4 WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$Y_M."' AND status = 1");

						
						if($query_check2){
							if($query_check2->num_rows() > 0){
								echo "\n".$value['docket_no']." ALREADY EXISTS...";
							}else{


								//INSERT
								$datenow = date("Y-m-d H:i:s");
								echo "\nINSERTING ".$value['docket_no']."...";
								$this->db->reconnect();
								$sql = "INSERT INTO F5T3 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', petitioner = '".$value['petitioner_name']."',docket_no='".$value['docket_no']."', psir_rec = '".$value['ppo_recommendation'] ."' ,psir_date = '".$value['psir_date'] ."' ,manifest = '".$value['manifest_date'] ."' , investigating_officer=NULL, status=1,source=2,created_by=0,created_date='".$datenow."'";
								#echo $sql;
								$query_insert = $this->db->query($sql);
						$this->releaseDb();

							}
						}

					}
				}
			}


			//F5 T4 & T3
			echo "\n\nTransferring to F5 T3 Started....";

			$query = $this->db->query("SELECT * FROM F5T3 WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1");

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}

			$this->db->reconnect();
			$array2 = array();
			$query = $this->db->query("SELECT * FROM F5T4 WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1");

			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array2, $value);
					}
					
				}
			}
			$result = $this->check_diff_multi($array1, $array2);
			foreach($result as $key => $value){
				$this->db->reconnect();
				$query_check = $this->db->query("SELECT docket_no FROM F5T3 WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."'");

				
				if($query_check){
					if($query_check->num_rows() > 0){
						echo "\n".$value['docket_no']." ALREADY EXISTS...";
					}else{
						//INSERT
						echo "\nINSERTING ".$value['docket_no']."...";
						$this->db->reconnect();
						$sql = "INSERT INTO F5T3 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', petitioner = '".$value['petitioner']."',docket_no='".$value['docket_no']."', psir_rec = '".$value['psir_rec'] ."' ,psir_date = '".$value['psir_date'] ."' ,manifest = '".$value['manifest'] ."' , investigating_officer='".$value['investigating_officer']."', status=1,source=2,created_by=0";
						#echo $sql;
						$query_insert = $this->db->query($sql);
						$this->releaseDb();


					}
				}
			}
			echo "\n\nTransferring to F5 T3 Done....";
			//


			//F5 T5 & T6
			echo "\n\nTransferring to F5 T5 Started....";

			$query = $this->db->query("SELECT docket_no,petitioner,received_date ,investigating_officer,field_office,referring_office,reasons FROM F5T5 WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1");

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}



			$query = $this->db->query("SELECT docket_no,petitioner,received_date ,investigating_officer,field_office,referring_office,reasons FROM F5T6_RCV WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1");

			
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}


			#var_dump($array1);




			$query = $this->db->query("SELECT docket_no,petitioner FROM F5T6_CMPLTD WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1");

			$array2 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array2, $value);
					}
					
				}
			}
			#var_dump($array2);
			$result = $this->check_diff_multi($array1, $array2);
			#var_dump($result);


			foreach($result as $key => $value){
				$this->db->reconnect();
				$query_check = $this->db->query("SELECT docket_no FROM F5T5 WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."'");

				
				if($query_check){
					if($query_check->num_rows() > 0){
						echo "\n".$value['docket_no']." ALREADY EXISTS...";
					}else{
						echo "\nINSERTING ".$value['docket_no']."...";
						$this->db->reconnect();
						$sql = "INSERT INTO F5T5 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', received_date = '".$value['received_date']."'";

						if (isset($value['petitioner'])) {
						    $sql .= ", petitioner = '".$value['petitioner']."'";
						}

						if (isset($value['investigating_officer'])) {
						    $sql .= ", investigating_officer='".$value['investigating_officer']."'";
						}

						if (isset($value['reasons'])) {
						    $sql .= ", reasons='".$value['reasons']."'";
						}

						$sql .= ", referring_office='".$value['referring_office']."', status=1, source=2, created_by=0";

						$query_insert = $this->db->query($sql);
						$this->releaseDb();


					}
				}
			}
			echo "\n\nTransferring to F5 T5 Done....";


			//F5T7(FEB) = F5T7(JAN) + F5T8(JAN) - F5T11 (JAN)
			echo "\n\nTransferring to F5 T7 Started....";

			$query = $this->db->query("SELECT * FROM F5T7 WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1");

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}


			$query = $this->db->query("SELECT * FROM F5T8 WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1");

			
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}


			#var_dump($array1);


			$query = $this->db->query("SELECT * FROM F5T11 WHERE field_office = '".$field_office."' and disposed_decision != 'Extension of Probation Period' and Y_M = '".$Y_M."' AND status = 1");

			$array2 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array2, $value);
					}
					
				}
			}
			#var_dump($array2);
			$result = $this->check_diff_multi($array1, $array2);
			#var_dump($result);
			foreach($result as $key => $value){
				$this->db->reconnect();
				$query_check = $this->db->query("SELECT docket_no FROM F5T7 WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."'");

				
				if($query_check){
					if($query_check->num_rows() > 0){
						echo "\n".$value['docket_no']." ALREADY EXISTS...";
					}else{
						//INSERT
						echo "\nINSERTING ".$value['docket_no']."...";
						$this->db->reconnect();
						$sql = "INSERT INTO F5T7 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', probationer = '".$value['probationer']."',case_classification='".$value['case_classification']."', received_date = '".$value['received_date'] ."' , supervising_officer='".$value['supervising_officer']."', probation_start='".$value['probation_start']."', probation_end='".$value['probation_end']."', status=1,source=2,created_by=0";
						// echo $sql;
						$query_insert = $this->db->query($sql);
						$this->releaseDb();


					}
				}
			}
			echo "\n\nTransferring to F5 T7 Done....";



			//F5T10(FEB) = F5T9(JAN) + F5T10(JAN) - F5T11(JAN)
			$this->db->reconnect();
			echo "\n\nTransferring to F5 T10 Started....";
			$sql = "SELECT * FROM F5T10 WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1";
			#echo $sql;
			$query = $this->db->query($sql);

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}

			$query = $this->db->query("SELECT *, disposed_decision as `submitted_decision`,disposed_date as `submitted_date`  FROM F5T9 WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1");

			
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}


			$this->db->reconnect();
			$array2 = array();
			$sql = "SELECT * FROM F5T11 WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1";
			$query = $this->db->query($sql);

			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array2, $value);
					}
					
				}
			}
			$result = $this->check_diff_multi($array1, $array2);
			
			foreach($result as $key => $value){
				$this->db->reconnect();
				$query_check = $this->db->query("SELECT docket_no FROM F5T10 WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."'");

				
				if($query_check){
					if($query_check->num_rows() > 0){
						echo "\n".$value['docket_no']." ALREADY EXISTS...";
					}else{
						//INSERT
						echo "\nINSERTING ".$value['docket_no']."...";
						$this->db->reconnect();
						$sql = "INSERT INTO F5T10 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', probationer = '".$value['probationer']."',docket_no='".$value['docket_no']."', submitted_decision = '".$value['submitted_decision'] ."' ,submitted_date = '".$value['submitted_date'] ."' ,supervising_officer = '".$value['supervising_officer'] ."', status=1,source=2,created_by=0";
						#echo $sql;
						$query_insert = $this->db->query($sql);
						$this->releaseDb();


					}
				}
			}
			echo "\n\nTransferring to F5 T10 Done....";
			//


			//F5 T9 ACTED to F5 T10
			/*$this->db->reconnect();
			echo "\n\nTransferring to F5 T10 Started....";
			echo "\n\n".$field_office;
			$sql = "SELECT * FROM F5T9 WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."'";
			#echo $sql;
			$query = $this->db->query($sql);

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}
			var_dump($array1);
			foreach($array1 as $key => $value){
				$this->db->reconnect();
				$query_check = $this->db->query("SELECT docket_no FROM F5T10 WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."'");

				
				if($query_check){
					if($query_check->num_rows() > 0){
						echo "\n".$value['docket_no']." ALREADY EXISTS...";
					}else{
						//INSERT
						$this->db->reconnect();
						$query_check2 = $this->db->query("SELECT docket_no FROM F5T11 WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$Y_M."'");
						if($query_check2){
							if($query_check2->num_rows() > 0){
								echo "\n".$value['docket_no']." ALREADY EXISTS...";
							}else{
								$datenow=date("Y-m-d H:i:s");
								echo "\nINSERTING ".$value['docket_no']."...";
								$this->db->reconnect();
								$sql = "INSERT INTO F5T10 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', probationer = '".$value['probationer']."',docket_no='".$value['docket_no']."', submitted_decision = '".$value['disposed_decision'] ."' ,submitted_date = '".$value['disposed_date'] ."' ,supervising_officer = NULL, status=1,source=2,created_by=0,created_date='".$datenow."'";
								#echo $sql;
								$query_insert = $this->db->query($sql);
							}
						}
						


					}
				}
			}
			echo "\n\nTransferring to F5 T10 Done....";
			*/


			//F5 T12 & T13
			$this->db->reconnect();
			echo "\n\nTransferring to F5 T12 Started....";
			$sql = "SELECT * FROM F5T12 WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1";
			#echo $sql;
			$query = $this->db->query($sql);

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}

			$sql = "SELECT * FROM F5T13_RCV WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1";
			#echo $sql;
			$query = $this->db->query($sql);

			
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}
			#var_dump($array1);

			$this->db->reconnect();
			$array2 = array();
			$sql = "SELECT * FROM F5T13_TERM WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1";
			#echo $sql;
			$query = $this->db->query($sql);

			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array2, $value);
					}
					
				}
			}
			$result = $this->check_diff_multi($array1, $array2);
			
			#var_dump($array2);
			#var_dump($result);
			foreach($result as $key => $value){
				$this->db->reconnect();
				$query_check = $this->db->query("SELECT docket_no FROM F5T12 WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."'");

				
				if($query_check){
					if($query_check->num_rows() > 0){
						echo "\n".$value['docket_no']." ALREADY EXISTS...";
					}else{
						//INSERT
						echo "\nINSERTING ".$value['docket_no']."...";
						$this->db->reconnect();
						$sql = "INSERT INTO F5T12 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', probationer = '".$value['probationer']."',docket_no='".$value['docket_no']."', referral_office = '".$value['referral_office'] ."' ,received_date = '".$value['received_date'] ."' ,case_classification = '".$value['case_classification'] ."' ,supervising_officer = '".$value['supervising_officer'] ."', status=1,source=2,created_by=0";
						#echo $sql;
						$query_insert = $this->db->query($sql);
						$this->releaseDb();


					}
				}
			}
			echo "\n\nTransferring to F5 T10 Done....";
			//
		}
		private function releaseDb(){
			if ($this->carryOverKeep) {
				return;
			}
			$this->db->close();
		}

		private function carryOverPlan($form){
			if ($form === 'F5') {
				return array(
					array('label' => 'Form 5 Table 1', 'method' => 'migrate_f5t1_v2', 'table' => 'F5T1'),
					array('label' => 'Form 5 Table 3', 'method' => 'migrate_f5t3_v2', 'table' => 'F5T3', 'phases' => 2),
					array('label' => 'Form 5 Table 5', 'method' => 'migrate_f5t5_v2', 'table' => 'F5T5'),
					array('label' => 'Form 5 Table 7', 'method' => 'migrate_f5t7_v2', 'table' => 'F5T7'),
					array('label' => 'Form 5 Table 10', 'method' => 'migrate_f5t10_v2', 'table' => 'F5T10'),
					array('label' => 'Form 5 Table 12', 'method' => 'migrate_f5t12_v2', 'table' => 'F5T12'),
				);
			}
			if ($form === 'F21') {
				return array(
					array('label' => 'Form 21 Table 1', 'method' => 'migrate_f21t1_v2', 'table' => 'F21T1'),
					array('label' => 'Form 21 Table 3', 'method' => 'migrate_f21t3_v2', 'table' => 'F21T3'),
					array('label' => 'Form 21 Table 5', 'method' => 'migrate_f21t5_v2', 'table' => 'F21T5'),
					array('label' => 'Form 21 Table 7 Pardon', 'method' => 'migrate_f21t7_pardon_v2', 'table' => 'F21T7_PARDON'),
					array('label' => 'Form 21 Table 7 Parole', 'method' => 'migrate_f21t7_parol_v2', 'table' => 'F21T7_PAROL'),
					array('label' => 'Form 21 Table 10 Pardon', 'method' => 'migrate_f21t10_pardon_v2', 'table' => 'F21T10_PARDON'),
					array('label' => 'Form 21 Table 10 Parole', 'method' => 'migrate_f21t10_parol_v2', 'table' => 'F21T10_PAROL'),
					array('label' => 'Form 21 Table 12 Pardon', 'method' => 'migrate_f21t12_pardon_v2', 'table' => 'F21T12_PARDON'),
					array('label' => 'Form 21 Table 12 Parole', 'method' => 'migrate_f21t12_parol_v2', 'table' => 'F21T12_PAROL'),
					array('label' => 'Form 21 Table 14 Pardon', 'method' => 'migrate_f21t14_pardon_v2', 'table' => 'F21T14_PARDON'),
					array('label' => 'Form 21 Table 14 Parole', 'method' => 'migrate_f21t14_parol_v2', 'table' => 'F21T14_PAROL'),
				);
			}
			return array();
		}

		private function carryOverFail($message){
			return json_encode(array(
				'status' => 'FAILED',
				'message' => $message,
				'finished' => false,
			));
		}

		private function carryOverNextMonth($ym){
			if (!preg_match('/^(\d{4})-(\d{2})$/', (string) $ym, $match)) {
				return null;
			}
			$year = (int) $match[1];
			$month = (int) $match[2];
			if ($month < 1 || $month > 12) {
				return null;
			}
			if ($month === 12) {
				return ($year + 1).'-01';
			}
			return sprintf('%04d-%02d', $year, $month + 1);
		}

		private function carryOverRunPath($runId){
			if (!preg_match('/^[a-f0-9]{16}$/', (string) $runId)) {
				return null;
			}
			return APPPATH.'cache/cmis_carryover/'.$runId.'.json';
		}

		private function loadCarryOverRun($runId){
			$path = $this->carryOverRunPath($runId);
			if ($path === null || !is_file($path)) {
				return null;
			}
			$data = json_decode((string) file_get_contents($path), true);
			return is_array($data) ? $data : null;
		}

		private function carryOverJson($value){
			$flags = JSON_UNESCAPED_UNICODE;
			if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
				$flags |= JSON_INVALID_UTF8_SUBSTITUTE;
			}
			$json = json_encode($value, $flags);
			return ($json === false) ? null : $json;
		}

		private function saveCarryOverRun($runId, $run){
			$path = $this->carryOverRunPath($runId);
			if ($path === null) {
				return;
			}
			$dir = dirname($path);
			if (!is_dir($dir)) {
				mkdir($dir, 0700, true);
			}
			$json = $this->carryOverJson($run);
			if ($json === null) {
				log_message('error', 'Carry over could not save the run file.');
				return;
			}
			file_put_contents($path, $json, LOCK_EX);
		}

		private function deleteCarryOverRun($runId){
			$path = $this->carryOverRunPath($runId);
			if ($path !== null && is_file($path)) {
				@unlink($path);
			}
		}

		private function startCarryOverRun($form, $payload, $next, $runId){
			$run = array(
				'form' => $form,
				'field_office' => (string) $payload->field_office,
				'Y_M' => (string) $payload->Y_M,
				'next' => $next,
				'done_steps' => array(),
			);
			$this->saveCarryOverRun($runId, $run);
			return $run;
		}

		private function carryOverSavedSentence($plan, $doneSteps, $next){
			$labels = array();
			if (is_array($doneSteps)) {
				foreach ($doneSteps as $done) {
					$done = (int) $done;
					if (isset($plan[$done])) {
						$labels[] = $plan[$done]['label'];
					}
				}
			}
			if (!$labels) {
				return '';
			}
			$verb = count($labels) === 1 ? 'was saved' : 'were saved';
			return ' '.implode(', ', $labels).' '.$verb.' for '.$next.'.';
		}

		private function carryOverQueueMessage($position) {
			$position = (int) $position;
			if ($position <= 1) {
				return 'This office is next. The carry-over will start automatically—just keep this window open.';
			}
			$ahead = $position - 1;
			$offices = ($ahead === 1) ? '1 office ahead' : $ahead.' offices ahead';
			return $offices.' of this one. The carry-over will start automatically—just keep this window open.';
		}

		private function flushPpisCarryOverQueue($queued){
			$keep = $this->carryOverKeep;
			$this->carryOverKeep = false;
			if (is_array($queued)) {
				foreach ($queued as $item) {
					if (!is_array($item) || count($item) < 3) {
						continue;
					}
					if ($item[0] === 't1') {
						$this->pushF5T1CarryOverToPpis($item[1], $item[2]);
					} else {
						$this->pushF5T5CarryOverToPpis($item[1], $item[2]);
					}
				}
			}
			$this->carryOverKeep = $keep;
		}

		private function carryOverWithGate($fn) {
			$dir = APPPATH.'cache/cmis_carryover';
			if (!is_dir($dir)) {
				mkdir($dir, 0700, true);
			}
			$fh = fopen($dir.'/gate.lock', 'c');
			if (!$fh || !flock($fh, LOCK_EX)) {
				if ($fh) {
					fclose($fh);
				}
				return array('error' => 'Carry over could not start. Try again.');
			}
			$path = $dir.'/gate.json';
			$gate = array('running' => array(), 'queued' => array());
			if (is_file($path)) {
				$decoded = json_decode((string) file_get_contents($path), true);
				if (is_array($decoded) && isset($decoded['running']) && isset($decoded['queued'])) {
					$gate = $decoded;
				}
			}
			try {
				$result = $fn($gate);
				if (!is_array($result)) {
					$result = array();
				}
				if (isset($result['gate']) && is_array($result['gate'])) {
					$json = $this->carryOverJson($result['gate']);
					if ($json !== null) {
						file_put_contents($path, $json, LOCK_EX);
					}
				}
				if (!empty($result['saveRuns']) && is_array($result['saveRuns'])) {
					foreach ($result['saveRuns'] as $id => $run) {
						$this->saveCarryOverRun($id, $run);
					}
				}
				return $result;
			} finally {
				flock($fh, LOCK_UN);
				fclose($fh);
			}
		}

		private function carryOverLoadGateRuns($gate) {
			$runs = array();
			foreach (array('running', 'queued') as $bucket) {
				if (!isset($gate[$bucket]) || !is_array($gate[$bucket])) {
					continue;
				}
				foreach ($gate[$bucket] as $job) {
					if (!isset($job['id'])) {
						continue;
					}
					$loaded = $this->loadCarryOverRun($job['id']);
					if ($loaded) {
						$runs[$job['id']] = $this->carryOverNormalizeRun($loaded);
					}
				}
			}
			return $runs;
		}

		private function carryOverNormalizeRun($run) {
			if (!is_array($run)) {
				return null;
			}
			$done = array();
			if (isset($run['done_steps']) && is_array($run['done_steps'])) {
				foreach ($run['done_steps'] as $step) {
					$done[] = (int) $step;
				}
			}
			$run['done_steps'] = $done;
			$run['only_step'] = Carry_over_state::storedOnlyStep(array_key_exists('only_step', $run) ? $run['only_step'] : null);
			if (!isset($run['cursor']) || !is_array($run['cursor'])) {
				$start = ($run['only_step'] === null) ? 0 : (int) $run['only_step'];
				$run['cursor'] = array('step' => $start, 'phase' => 0, 'offset' => 0);
			}
			$run['cursor']['step'] = (int) $run['cursor']['step'];
			$run['cursor']['phase'] = isset($run['cursor']['phase']) ? (int) $run['cursor']['phase'] : 0;
			$run['cursor']['offset'] = isset($run['cursor']['offset']) ? (int) $run['cursor']['offset'] : 0;
			if (!isset($run['ppis']) || !is_array($run['ppis'])) {
				$run['ppis'] = array();
			}
			if (!isset($run['lists']) || !is_array($run['lists'])) {
				$run['lists'] = array();
			}
			if (!isset($run['ppis_misses'])) {
				$run['ppis_misses'] = 0;
			}
			if (!isset($run['ppis_fail_streak'])) {
				$run['ppis_fail_streak'] = 0;
			}
			if (!isset($run['ppis_stopped'])) {
				$run['ppis_stopped'] = false;
			}
			if (!isset($run['ppis_ready'])) {
				$run['ppis_ready'] = false;
			}
			if (!isset($run['ppis_hold_until'])) {
				$run['ppis_hold_until'] = 0;
			}
			if (!isset($run['ppis_batch_tries'])) {
				$run['ppis_batch_tries'] = 0;
			}
			if (!isset($run['ppis_confirming'])) {
				$run['ppis_confirming'] = 0;
			}
			$run['ppis_confirming'] = (int) $run['ppis_confirming'];
			if (!isset($run['ppis_confirm_deadline'])) {
				$run['ppis_confirm_deadline'] = 0;
			}
			$run['ppis_confirm_deadline'] = (int) $run['ppis_confirm_deadline'];
			if (!isset($run['ppis_confirm_reason'])) {
				$run['ppis_confirm_reason'] = '';
			}
			if (!isset($run['tick'])) {
				$run['tick'] = 0;
			}
			if (!isset($run['status']) || $run['status'] === '') {
				$run['status'] = 'running';
			}
			if (!array_key_exists('active', $run)) {
				$run['active'] = null;
			}
			return $run;
		}

		private function carryOverReadOnlyStep($payload, $plan) {
			if (!isset($payload->onlyStep) || $payload->onlyStep === null || $payload->onlyStep === '') {
				return null;
			}
			if (is_bool($payload->onlyStep) || !is_numeric($payload->onlyStep) || (int) $payload->onlyStep != $payload->onlyStep) {
				return false;
			}
			$only = (int) $payload->onlyStep;
			if ($only < 0 || $only >= count($plan)) {
				return false;
			}
			return $only;
		}

		private function carryOverReadOffset($payload) {
			if (!isset($payload->offset) || $payload->offset === null || $payload->offset === '') {
				return 0;
			}
			if (is_bool($payload->offset) || !is_numeric($payload->offset) || (int) $payload->offset != $payload->offset || (int) $payload->offset < 0) {
				return false;
			}
			return (int) $payload->offset;
		}

		private function carryOverSliceMeta($run) {
			$step = isset($run['cursor']['step']) ? (int) $run['cursor']['step'] : 0;
			$phase = isset($run['cursor']['phase']) ? (int) $run['cursor']['phase'] : 0;
			$key = $step.':'.$phase;
			$total = (isset($run['lists'][$key]) && is_array($run['lists'][$key])) ? count($run['lists'][$key]) : 0;
			$offset = isset($run['cursor']['offset']) ? (int) $run['cursor']['offset'] : 0;
			$done = ($total > 0) ? min($offset, $total) : 0;
			return array($done, $total);
		}

		private function carryOverView($plan, $run, $gate, $runId, $asChunk, $labelStep = null) {
			$stepCount = count($plan);
			list($done, $total, $finished) = Carry_over_state::progress($run, $stepCount);
			$cursorStep = isset($run['cursor']['step']) ? (int) $run['cursor']['step'] : 0;
			$shown = ($labelStep === null) ? $cursorStep : (int) $labelStep;
			if (!isset($plan[$shown])) {
				$shown = $cursorStep;
			}
			$label = isset($plan[$shown]) ? $plan[$shown]['label'] : 'Carry over';
			$tableFinished = Carry_over_state::stepIsDone($run, $shown);
			$claim = 'none';
			if (isset($run['active']['expires_at']) && (int) $run['active']['expires_at'] > time()) {
				$claim = 'active';
			} else if (!empty($run['active'])) {
				$claim = 'expired';
			}
			if ($finished || (isset($run['status']) && $run['status'] === 'finished')) {
				$status = 'SUCCESS';
			} else if ($asChunk) {
				$status = 'SUCCESS';
			} else if (isset($run['status']) && $run['status'] === 'queued') {
				$status = 'QUEUED';
			} else {
				$status = 'RUNNING';
			}
			$message = $finished ? 'CARRYOVER SUCCESSFULLY' : ($tableFinished ? $label.' complete' : $label);
			if ($finished) {
				$misses = isset($run['ppis_misses']) ? (int) $run['ppis_misses'] : 0;
				if ($misses === 1) {
					$message .= ' 1 docket was not created in PPIS.';
				} else if ($misses > 1) {
					$message .= ' '.$misses.' dockets were not created in PPIS.';
				}
			}
			list($sliceDone, $sliceTotal) = $this->carryOverSliceMeta($run);
			$body = array(
				'status' => $status,
				'message' => $message,
				'label' => $label,
				'done' => $done,
				'total' => $total,
				'finished' => $finished,
				'tableFinished' => $tableFinished,
				'step' => isset($run['cursor']['step']) ? (int) $run['cursor']['step'] : 0,
				'offset' => isset($run['cursor']['offset']) ? (int) $run['cursor']['offset'] : 0,
				'phase' => isset($run['cursor']['phase']) ? (int) $run['cursor']['phase'] : 0,
				'tick' => isset($run['tick']) ? (int) $run['tick'] : 0,
				'claim' => $claim,
				'done_steps' => array_values($run['done_steps']),
				'ppisMisses' => isset($run['ppis_misses']) ? (int) $run['ppis_misses'] : 0,
				'ppisLeft' => (isset($run['ppis']) && is_array($run['ppis'])) ? count($run['ppis']) : 0,
				'sliceDone' => $sliceDone,
				'sliceTotal' => $sliceTotal,
			);
			$holdUntil = isset($run['ppis_hold_until']) ? (int) $run['ppis_hold_until'] : 0;
			if (!$finished && !empty($run['ppis_ready']) && $holdUntil > time()) {
				$waitMs = ($holdUntil - time()) * 1000;
				if ($waitMs < 1) {
					$waitMs = 1;
				}
				$body['ppisWait'] = true;
				$body['ppisWaitMs'] = $waitMs;
				$body['message'] = !empty($run['ppis_confirming'])
					? 'Checking which dockets PPIS already saved.'
					: (($waitMs >= 5000)
						? 'Form rows are saved. Sending docket numbers to PPIS in a few seconds.'
						: 'Sending the next dockets to PPIS.');
			}
			if (!$asChunk && isset($run['status']) && $run['status'] === 'queued' && !$finished) {
				$position = Carry_over_state::position($gate, $runId);
				$body['status'] = 'QUEUED';
				$body['position'] = $position;
				$body['message'] = $this->carryOverQueueMessage($position);
			}
			return $body;
		}

		private function carryOverPrepareRun($gate, $runs, $form, $payload, $next, $step, $runId, $only, $create) {
			$run = isset($runs[$runId]) ? $runs[$runId] : null;
			if ($run === null) {
				$loaded = $this->loadCarryOverRun($runId);
				if ($loaded) {
					$run = $this->carryOverNormalizeRun($loaded);
				}
			}
			if ($run === null) {
				if (!$create) {
					return array('error' => 'Carry over could not continue this run. Tables that already finished were saved.');
				}
				$startStep = ($only === null) ? 0 : (int) $only;
				if ((int) $step !== $startStep) {
					return array('error' => 'Carry over could not continue this run. Tables that already finished were saved.');
				}
				$run = Carry_over_state::blankRun($form, $payload->field_office, $payload->Y_M, $next, $only, time());
			}
			if ($run['form'] !== $form || $run['field_office'] !== $payload->field_office || $run['Y_M'] !== $payload->Y_M || $run['next'] !== $next) {
				return array('error' => 'The carry over run does not match this form.');
			}
			if ($only !== null && $run['only_step'] !== null && (int) $run['only_step'] !== (int) $only) {
				return array('error' => 'The carry over run does not match this form.');
			}
			$run = Carry_over_state::skipFinishedCursor($run, count($this->carryOverPlan($form)));
			return array('run' => $run);
		}

		private function carryOverStatus($form, $payload, $next, $step, $runId, $only) {
			return $this->carryOverLine($form, $payload, $next, $step, $runId, $only, false);
		}

		private function returnFormApprovalToNew($approvalId, $formTable, $ym, $office, $officeId, $updatedBy) {
			$db = $this->load->database('expansion', TRUE);
			if (!$db) {
				return 'blocked';
			}
			$query = $db->query(
				'SELECT approval_status, form_table, y_m, field_office_name, field_office_id FROM form_approval WHERE id = ? AND status = 1 LIMIT 1',
				array((int) $approvalId)
			);
			if (!$query) {
				return 'blocked';
			}
			$row = $query->row_array();
			if (!$row) {
				return 'blocked';
			}
			if ((string) $row['form_table'] !== (string) $formTable || (string) $row['y_m'] !== (string) $ym) {
				return 'blocked';
			}
			$nameOk = ((string) $row['field_office_name'] === (string) $office);
			$idOk = ($officeId !== '' && (string) $row['field_office_id'] === (string) $officeId);
			if (!$nameOk && !$idOk) {
				return 'blocked';
			}
			if ((string) $row['approval_status'] === 'NEW') {
				return 'already';
			}
			if ((string) $row['approval_status'] !== 'APPROVED') {
				return 'blocked';
			}
			$updated = $db->query(
				"UPDATE form_approval SET approval_status = ?, approval_date = NULL, approver_id = NULL, updated_by = ?, updated_date = ? WHERE id = ? AND approval_status = 'APPROVED' AND form_table = ? AND y_m = ? AND status = 1",
				array('NEW', $updatedBy, date('Y-m-d H:i:s'), (int) $approvalId, $formTable, $ym)
			);
			if (!$updated || (int) $db->affected_rows() !== 1) {
				return 'blocked';
			}
			return 'updated';
		}

		private function carryOverCancel($form, $payload, $next, $step, $runId, $only) {
			$approvalId = isset($payload->approvalId) ? (int) $payload->approvalId : 0;
			$formTable = isset($payload->formTable) ? (string) $payload->formTable : '';
			if ($approvalId <= 0 || ($form !== 'F5' && $form !== 'F21') || $formTable !== $form) {
				return $this->carryOverFail('The form to return to New was not found.');
			}
			$officeId = isset($payload->officeId) ? preg_replace('/[^A-Za-z0-9_-]/', '', (string) $payload->officeId) : '';
			$updatedBy = isset($payload->updatedBy) ? substr(preg_replace('/[^A-Za-z0-9_-]/', '', (string) $payload->updatedBy), 0, 64) : '';
			$locked = $this->carryOverWithGate(function ($gate) use ($form, $payload, $next, $step, $runId, $only, $approvalId, $formTable, $officeId, $updatedBy) {
				$runs = $this->carryOverLoadGateRuns($gate);
				$now = time();
				list($gate, $runs) = Carry_over_state::reap($gate, $runs, $now);
				$prepared = $this->carryOverPrepareRun($gate, $runs, $form, $payload, $next, $step, $runId, $only, false);
				if (isset($prepared['error'])) {
					return array('error' => $prepared['error']);
				}
				$run = $prepared['run'];
				if (isset($run['status']) && $run['status'] === 'cancelled') {
					return array('out' => 'cancelled');
				}
				$runs[$runId] = $run;
				$decision = Carry_over_state::cancelQueued($gate, $runs, $runId, $now);
				if ($decision['type'] === 'running') {
					return array('out' => 'running');
				}
				list($ignoredDone, $ignoredTotal, $finished) = Carry_over_state::progress($run, count($this->carryOverPlan($form)));
				if ($finished || (isset($run['status']) && $run['status'] === 'finished')) {
					return array('out' => 'absent');
				}
				if ($decision['type'] !== 'cancelled') {
					$run['status'] = 'cancelled';
					$run['active'] = null;
					$run['touched_at'] = $now;
					$gate = Carry_over_state::release($gate, $runId);
					$decision = array('gate' => $gate, 'runs' => $runs);
					$decision['runs'][$runId] = $run;
				}
				$saved = $this->returnFormApprovalToNew($approvalId, $formTable, $payload->Y_M, $payload->field_office, $officeId, $updatedBy);
				if ($saved !== 'updated' && $saved !== 'already') {
					return array('out' => 'approval');
				}
				return array(
					'gate' => $decision['gate'],
					'saveRuns' => $decision['runs'],
					'out' => 'cancelled',
				);
			});
			if (isset($locked['out']) && $locked['out'] === 'cancelled') {
				return json_encode(array(
					'status' => 'CANCELLED',
					'message' => 'This office left the line. The form is New again.',
					'finished' => false,
				));
			}
			if (isset($locked['out']) && $locked['out'] === 'running') {
				return json_encode(array(
					'status' => 'RUNNING',
					'message' => 'Carry over has started for this office.',
					'finished' => false,
				));
			}
			if (isset($locked['out']) && $locked['out'] === 'absent') {
				return json_encode(array(
					'status' => 'ABSENT',
					'message' => 'This office is no longer waiting.',
					'finished' => false,
				));
			}
			if (isset($locked['out']) && $locked['out'] === 'approval') {
				return $this->carryOverFail('The form could not be returned to New. This office is still waiting.');
			}
			return $this->carryOverFail(isset($locked['error']) ? $locked['error'] : 'The form could not be returned to New. This office is still waiting.');
		}

		private function carryOverBusy($reason, $message, $run, $plan) {
			$shown = isset($run['cursor']['step']) ? (int) $run['cursor']['step'] : 0;
			$label = isset($plan[$shown]) ? $plan[$shown]['label'] : 'Carry over';
			list($done, $total, $finished) = Carry_over_state::progress($run, count($plan));
			list($sliceDone, $sliceTotal) = $this->carryOverSliceMeta($run);
			return json_encode(array(
				'status' => 'BUSY',
				'reason' => $reason,
				'message' => $message,
				'label' => $label,
				'done' => $done,
				'total' => $total,
				'finished' => false,
				'tableFinished' => false,
				'step' => isset($run['cursor']['step']) ? (int) $run['cursor']['step'] : 0,
				'offset' => isset($run['cursor']['offset']) ? (int) $run['cursor']['offset'] : 0,
				'phase' => isset($run['cursor']['phase']) ? (int) $run['cursor']['phase'] : 0,
				'tick' => isset($run['tick']) ? (int) $run['tick'] : 0,
				'claim' => ($reason === 'active') ? 'active' : 'none',
				'done_steps' => isset($run['done_steps']) ? array_values($run['done_steps']) : array(),
				'sliceDone' => $sliceDone,
				'sliceTotal' => $sliceTotal,
			));
		}

		private function carryOverQueued($run, $plan, $position) {
			$shown = isset($run['cursor']['step']) ? (int) $run['cursor']['step'] : 0;
			$label = isset($plan[$shown]) ? $plan[$shown]['label'] : 'Carry over';
			$position = (int) $position;
			$message = $this->carryOverQueueMessage($position);
			list($done, $total, $finished) = Carry_over_state::progress($run, count($plan));
			list($sliceDone, $sliceTotal) = $this->carryOverSliceMeta($run);
			return json_encode(array(
				'status' => 'QUEUED',
				'position' => $position,
				'message' => $message,
				'label' => $label,
				'done' => $done,
				'total' => $total,
				'finished' => false,
				'tableFinished' => false,
				'step' => isset($run['cursor']['step']) ? (int) $run['cursor']['step'] : 0,
				'offset' => isset($run['cursor']['offset']) ? (int) $run['cursor']['offset'] : 0,
				'phase' => isset($run['cursor']['phase']) ? (int) $run['cursor']['phase'] : 0,
				'tick' => isset($run['tick']) ? (int) $run['tick'] : 0,
				'claim' => 'none',
				'done_steps' => isset($run['done_steps']) ? array_values($run['done_steps']) : array(),
				'sliceDone' => $sliceDone,
				'sliceTotal' => $sliceTotal,
			));
		}

		private function carryOverDoUnit($payload, $run, $plan) {
			$stepCount = count($plan);
			$step = (int) $run['cursor']['step'];
			if (!isset($plan[$step])) {
				return array('failed' => true, 'run' => $run, 'labelStep' => $step);
			}
			$phase = (int) $run['cursor']['phase'];
			$offset = (int) $run['cursor']['offset'];
			$spec = $plan[$step];
			$phases = isset($spec['phases']) ? (int) $spec['phases'] : 1;
			$key = $step.':'.$phase;
			if (!empty($run['ppis_ready'])) {
				if (empty($run['ppis'])) {
					$run['ppis_ready'] = false;
					$run = Carry_over_state::afterTableDone($run, $stepCount);
					$run['tick'] = (int) $run['tick'] + 1;
					return array('failed' => false, 'run' => $run, 'labelStep' => $step);
				}
				$holdUntil = isset($run['ppis_hold_until']) ? (int) $run['ppis_hold_until'] : 0;
				if ($holdUntil > time()) {
					$run['tick'] = (int) $run['tick'] + 1;
					return array('failed' => false, 'run' => $run, 'labelStep' => $step);
				}
				$this->carryOverKeep = false;
				$run = $this->carryOverDrainPpis($run, $stepCount);
				return array('failed' => false, 'run' => $run, 'labelStep' => $step);
			}
			if (!isset($run['lists'][$key]) || !is_array($run['lists'][$key])) {
				$this->carryListOnly = true;
				$this->carryInsertOnly = false;
				$this->carryPhase = $phase;
				$this->carryListed = array();
				$this->ppisCarryOverQueue = array();
				try {
					$this->{$spec['method']}($payload);
				} catch (Throwable $e) {
					$this->carryListOnly = false;
					log_message('error', 'Carry over failed at '.$spec['label']);
					return array('failed' => true, 'run' => $run, 'labelStep' => $step);
				}
				$this->carryListOnly = false;
				$run['lists'][$key] = array_values($this->carryListed);
			}
			$list = $run['lists'][$key];
			if ($offset >= count($list)) {
				if ($phase + 1 < $phases) {
					$run['cursor']['phase'] = $phase + 1;
					$run['cursor']['offset'] = 0;
				} else if (!empty($run['ppis'])) {
					$run['ppis_ready'] = true;
					$run['ppis_hold_until'] = time() + 8;
					$run['ppis_batch_tries'] = 0;
				} else {
					$run = Carry_over_state::afterTableDone($run, $stepCount);
				}
				$run['tick'] = (int) $run['tick'] + 1;
				return array('failed' => false, 'run' => $run, 'labelStep' => $step);
			}
			$slice = array_slice($list, $offset, Carry_over_state::$chunkSize);
			$this->ppisCarryOverQueue = array();
			$this->carryOverKeep = true;
			$this->carryInsertOnly = true;
			$this->carryInsertRows = $slice;
			$this->carryPhase = $phase;
			$this->db->trans_begin();
			$failed = false;
			try {
				$this->{$spec['method']}($payload);
			} catch (Throwable $e) {
				$failed = true;
				log_message('error', 'Carry over failed at '.$spec['label']);
			}
			$this->carryInsertOnly = false;
			if ($failed || $this->db->trans_status() === FALSE) {
				$this->db->trans_rollback();
				$this->carryOverKeep = false;
				$this->ppisCarryOverQueue = array();
				return array('failed' => true, 'run' => $run, 'labelStep' => $step);
			}
			$this->db->trans_commit();
			$this->carryOverKeep = false;
			$queued = $this->ppisCarryOverQueue;
			$this->ppisCarryOverQueue = array();
			$run = Carry_over_state::noteSlice($run, $phases, count($slice), $queued, $stepCount);
			return array('failed' => false, 'run' => $run, 'labelStep' => $step);
		}

		private function carryOverDrainPpis($run, $stepCount) {
			if (!empty($run['ppis_confirming'])) {
				return $this->ppisConfirmBatch($run, $stepCount);
			}
			if (!empty($run['ppis_stopped'])) {
				$this->ppisSaveQueuedFailures($run, 'PPIS was not called after an earlier failure');
				return Carry_over_state::missRemainingPpis($run, $stepCount);
			}
			$posts = array();
			$index = 0;
			while ($index < count($run['ppis']) && count($posts) < 40) {
				$built = $this->ppisCarryItem($run['ppis'][$index]);
				if ($built === null) {
					array_splice($run['ppis'], $index, 1);
					$run = Carry_over_state::notePpis($run, false, $stepCount);
					continue;
				}
				$posts[] = $built;
				$index++;
			}
			if (!$posts) {
				return $run;
			}
			$items = array();
			foreach ($posts as $built) {
				$items[] = $built['payload'];
			}
			// shortcut: 15 second cap for one list of 40, raise it only if those upserts need longer and still finish inside the 25 second request
			$this->ppisCurlTimeout = 15;
			$ch = $this->ppisOpen('/ppis/create-batch');
			try {
				if ($ch === false) {
					log_message('error', 'PPIS carry-over could not open a connection');
					return $this->ppisDeferFailedBatch($run, $posts, 'PPIS did not respond', 0);
				}
				curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(array('items' => $items)));
				$body = curl_exec($ch);
				$errno = curl_errno($ch);
				$http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
				$parsed = $this->ppisBatchResults($body, count($posts));
				if ($errno || $http < 200 || $http >= 300 || $parsed === null) {
					log_message('error', 'PPIS carry-over batch HTTP '.$http.' curl '.$errno.' body '.$body);
					// shortcut: 70 seconds for a timed-out batch to show up in PPIS, raise it if a batch of 40 still finishes later than that
					$settle = ($errno === 28 || $errno === 52 || $errno === 56 || $http >= 500) ? 70 : 0;
					return $this->ppisDeferFailedBatch($run, $posts, 'PPIS did not respond', $settle);
				}
				foreach ($parsed as $i => $row) {
					$queued = isset($run['ppis'][0]) ? $run['ppis'][0] : null;
					array_shift($run['ppis']);
					$action = $row['action'];
					$ok = $action === 'CREATED' || $action === 'RECLASSIFIED' || $action === 'SKIPPED';
					if ($ok) {
						$this->ppisMarkRetrySent($posts[$i]);
					} else {
						$reason = $row['message'] !== '' ? $row['message'] : 'PPIS rejected the docket';
						log_message('error', $posts[$i]['label'].' '.$posts[$i]['docket'].' '.$action.' '.$reason);
						$this->ppisSaveRetry($posts[$i], $reason, $this->ppisOfficeName($queued));
					}
					$run = Carry_over_state::notePpis($run, $ok, $stepCount);
				}
				$run['ppis_batch_tries'] = 0;
				if (!empty($run['ppis'])) {
					$run['ppis_hold_until'] = time() + 2;
				}
				return $run;
			} finally {
				if ($ch !== false) {
					curl_close($ch);
				}
				$this->ppisCurlTimeout = 20;
			}
		}

		private function ppisDeferFailedBatch($run, $posts, $reason, $settleSeconds) {
			$count = count($posts);
			if ($count < 1) {
				return $run;
			}
			$settleSeconds = (int) $settleSeconds;
			if ($settleSeconds < 0) {
				$settleSeconds = 0;
			}
			$run['ppis_confirming'] = $count;
			$run['ppis_confirm_deadline'] = time() + $settleSeconds;
			$run['ppis_confirm_reason'] = (string) $reason;
			$run['ppis_hold_until'] = time() + ($settleSeconds > 0 ? 8 : 0);
			$run['ppis_batch_tries'] = 0;
			$run['tick'] = (int) $run['tick'] + 1;
			return $run;
		}

		private function ppisConfirmBatch($run, $stepCount) {
			$want = (int) $run['ppis_confirming'];
			if ($want < 1 || empty($run['ppis'])) {
				$run['ppis_confirming'] = 0;
				return $run;
			}
			$posts = array();
			$index = 0;
			while ($index < count($run['ppis']) && count($posts) < $want) {
				$built = $this->ppisCarryItem($run['ppis'][$index]);
				if ($built === null) {
					array_splice($run['ppis'], $index, 1);
					$want--;
					$run = Carry_over_state::notePpis($run, false, $stepCount);
					continue;
				}
				$posts[] = $built;
				$index++;
			}
			$run['ppis_confirming'] = count($posts);
			if (!$posts) {
				return $run;
			}
			$items = array();
			foreach ($posts as $built) {
				$items[] = $built['payload'];
			}
			$parsed = $this->ppisReadStatus($items);
			$deadline = isset($run['ppis_confirm_deadline']) ? (int) $run['ppis_confirm_deadline'] : time();
			$reason = (isset($run['ppis_confirm_reason']) && $run['ppis_confirm_reason'] !== '') ? $run['ppis_confirm_reason'] : 'PPIS did not respond';
			if ($parsed === null) {
				if (time() < $deadline) {
					$run['ppis_hold_until'] = min($deadline, time() + 15);
					$run['tick'] = (int) $run['tick'] + 1;
					return $run;
				}
				return $this->ppisGiveUpBatch($run, $posts, $stepCount, $reason);
			}
			if (time() < $deadline) {
				foreach ($parsed as $i => $row) {
					$sentType = isset($posts[$i]['payload']['type']) ? $posts[$i]['payload']['type'] : '';
					$verdict = Carry_over_state::ppisVerdict($row['action'], $sentType);
					if ($verdict === 'pending' || $verdict === 'missing') {
						$run['ppis_hold_until'] = min($deadline, time() + 15);
						$run['tick'] = (int) $run['tick'] + 1;
						return $run;
					}
				}
			}
			foreach ($parsed as $i => $row) {
				$queued = isset($run['ppis'][0]) ? $run['ppis'][0] : null;
				array_shift($run['ppis']);
				$sentType = isset($posts[$i]['payload']['type']) ? $posts[$i]['payload']['type'] : '';
				$verdict = Carry_over_state::ppisVerdict($row['action'], $sentType);
				$ok = ($verdict === 'accepted' || $verdict === 'skipped');
				if ($ok) {
					$this->ppisMarkRetrySent($posts[$i]);
				} else {
					$this->ppisSaveRetry($posts[$i], $reason, $this->ppisOfficeName($queued));
				}
				$run = Carry_over_state::notePpis($run, $ok, $stepCount);
			}
			$run['ppis_confirming'] = 0;
			$run['ppis_confirm_deadline'] = 0;
			$run['ppis_confirm_reason'] = '';
			if (!empty($run['ppis'])) {
				$run['ppis_hold_until'] = time() + 2;
			}
			return $run;
		}

		private function ppisGiveUpBatch($run, $posts, $stepCount, $reason) {
			$count = count($posts);
			for ($i = 0; $i < $count; $i++) {
				if (empty($run['ppis'])) {
					break;
				}
				$queued = $run['ppis'][0];
				array_shift($run['ppis']);
				$this->ppisSaveRetry($posts[$i], $reason, $this->ppisOfficeName($queued));
				$run = Carry_over_state::notePpis($run, false, $stepCount);
			}
			$run['ppis_confirming'] = 0;
			$run['ppis_confirm_deadline'] = 0;
			$run['ppis_confirm_reason'] = '';
			$run['ppis_batch_tries'] = 0;
			if (!empty($run['ppis'])) {
				$run['ppis_hold_until'] = time() + 2;
			}
			return $run;
		}

		private function ppisReadStatus($items) {
			$this->ppisCurlTimeout = 10;
			$ch = $this->ppisOpen('/ppis/carry-over-status');
			try {
				if ($ch === false || !$items) {
					return null;
				}
				curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(array('items' => $items)));
				$body = curl_exec($ch);
				$errno = curl_errno($ch);
				$http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
				if ($errno || $http < 200 || $http >= 300) {
					log_message('error', 'PPIS carry-over status HTTP '.$http.' curl '.$errno.' body '.$body);
					return null;
				}
				return $this->ppisBatchResults($body, count($items));
			} finally {
				if ($ch !== false) {
					curl_close($ch);
				}
				$this->ppisCurlTimeout = 20;
			}
		}

		private function ppisBatchResults($body, $count) {
			$decoded = json_decode($body, true);
			if (!is_array($decoded) || (isset($decoded['status']) && $decoded['status'] !== 'SUCCESS') || !isset($decoded['response']) || !is_array($decoded['response']) || count($decoded['response']) !== $count) {
				return null;
			}
			$actions = array();
			foreach ($decoded['response'] as $row) {
				$actions[] = array(
					'action' => (is_array($row) && isset($row['action'])) ? (string) $row['action'] : '',
					'message' => (is_array($row) && isset($row['message']) && $row['message'] !== null) ? (string) $row['message'] : '',
				);
			}
			return $actions;
		}

		private function ppisOfficeName($item) {
			if (is_array($item) && isset($item[1]) && is_array($item[1]) && isset($item[1]['field_office'])) {
				return (string) $item[1]['field_office'];
			}
			return '';
		}

		private function ppisSaveQueuedFailures($run, $reason) {
			if (empty($run['ppis']) || !is_array($run['ppis'])) {
				return;
			}
			foreach ($run['ppis'] as $item) {
				$built = $this->ppisCarryItem($item);
				if ($built === null) {
					continue;
				}
				$this->ppisSaveRetry($built, $reason, $this->ppisOfficeName($item));
			}
		}

		private function ppisEnsureRetryTable() {
			if ($this->ppisRetryReady) {
				return true;
			}
			$ok = $this->db->query("CREATE TABLE IF NOT EXISTS ppis_retry (
				id INT UNSIGNED NOT NULL AUTO_INCREMENT,
				docket_no VARCHAR(64) NOT NULL,
				field_office_id VARCHAR(64) NOT NULL,
				field_office VARCHAR(255) NOT NULL DEFAULT '',
				full_name VARCHAR(255) NOT NULL DEFAULT '',
				ppis_type VARCHAR(32) NOT NULL,
				reason VARCHAR(500) NOT NULL DEFAULT '',
				payload TEXT NOT NULL,
				status VARCHAR(16) NOT NULL DEFAULT 'failed',
				updated_at DATETIME NOT NULL,
				PRIMARY KEY (id),
				UNIQUE KEY uq_ppis_retry (docket_no, field_office_id, ppis_type)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8");
			$this->ppisRetryReady = ($ok !== false);
			return $this->ppisRetryReady;
		}

		private function ppisSaveRetry($built, $reason, $fieldOffice = '') {
			try {
				if (!is_array($built) || empty($built['payload']) || !$this->ppisEnsureRetryTable()) {
					return;
				}
				$payload = $built['payload'];
				$docket = isset($payload['docketNumber']) ? trim((string) $payload['docketNumber']) : '';
				$officeId = isset($payload['fieldOfficeId']) ? trim((string) $payload['fieldOfficeId']) : '';
				$type = isset($payload['type']) ? trim((string) $payload['type']) : '';
				if ($docket === '' || $officeId === '' || $type === '') {
					return;
				}
				$encoded = json_encode($payload);
				if ($encoded === false) {
					return;
				}
				$name = isset($payload['fullName']) ? (string) $payload['fullName'] : '';
				$this->db->query(
					"INSERT INTO ppis_retry (docket_no, field_office_id, field_office, full_name, ppis_type, reason, payload, status, updated_at)
					VALUES (?, ?, ?, ?, ?, ?, ?, 'failed', NOW())
					ON DUPLICATE KEY UPDATE field_office = VALUES(field_office), full_name = VALUES(full_name), reason = VALUES(reason), payload = VALUES(payload), status = 'failed', updated_at = NOW()",
					array($docket, $officeId, (string) $fieldOffice, $name, $type, substr((string) $reason, 0, 500), $encoded)
				);
			} catch (Throwable $e) {
				log_message('error', 'PPIS retry list was not saved: '.$e->getMessage());
			}
		}

		private function ppisMarkRetrySent($built) {
			try {
				if (!is_array($built) || empty($built['payload']) || !$this->ppisEnsureRetryTable()) {
					return;
				}
				$payload = $built['payload'];
				$this->db->query(
					"UPDATE ppis_retry SET status = 'sent', reason = '', updated_at = NOW() WHERE docket_no = ? AND field_office_id = ? AND ppis_type = ? AND status = 'failed'",
					array(
						isset($payload['docketNumber']) ? (string) $payload['docketNumber'] : '',
						isset($payload['fieldOfficeId']) ? (string) $payload['fieldOfficeId'] : '',
						isset($payload['type']) ? (string) $payload['type'] : '',
					)
				);
			} catch (Throwable $e) {
				log_message('error', 'PPIS retry list was not updated: '.$e->getMessage());
			}
		}

		private function ppisClearRows($rows) {
			if (!$rows) {
				return 0;
			}
			$cleared = 0;
			$offset = 0;
			$total = count($rows);
			while ($offset < $total) {
				$slice = array_slice($rows, $offset, 100);
				$offset += count($slice);
				$items = array();
				$usable = array();
				foreach ($slice as $row) {
					$docket = isset($row['docket_no']) ? trim((string) $row['docket_no']) : '';
					$office = isset($row['field_office_id']) ? trim((string) $row['field_office_id']) : '';
					if ($docket === '' || $office === '') {
						continue;
					}
					$items[] = array('docketNumber' => $docket, 'fieldOfficeId' => $office);
					$usable[] = $row;
				}
				if (!$usable) {
					continue;
				}
				$parsed = $this->ppisReadStatus($items);
				if ($parsed === null) {
					return $cleared;
				}
				foreach ($parsed as $i => $result) {
					$verdict = Carry_over_state::ppisVerdict($result['action'], isset($usable[$i]['ppis_type']) ? $usable[$i]['ppis_type'] : '');
					if ($verdict !== 'accepted' && $verdict !== 'skipped') {
						continue;
					}
					$this->db->query(
						"UPDATE ppis_retry SET status = 'sent', reason = '', updated_at = NOW() WHERE id = ? AND status = 'failed'",
						array((int) $usable[$i]['id'])
					);
					$cleared++;
				}
			}
			return $cleared;
		}

		private function ppisClearAlreadySaved($onlyIds) {
			if (!$this->ppisEnsureRetryTable()) {
				return 0;
			}
			if (is_array($onlyIds)) {
				if (!$onlyIds) {
					return 0;
				}
				$query = $this->db->query("SELECT id, docket_no, field_office_id, ppis_type FROM ppis_retry WHERE status = 'failed' AND id IN (".implode(',', $onlyIds).")");
			} else {
				$query = $this->db->query("SELECT id, docket_no, field_office_id, ppis_type FROM ppis_retry WHERE status = 'failed'");
			}
			$rows = $query ? $query->result_array() : array();
			return $this->ppisClearRows($rows);
		}

		public function ppisFailedList() {
			if (!$this->ppisEnsureRetryTable()) {
				return json_encode(array('status' => 'FAILED', 'message' => 'The retry list could not be opened.', 'rows' => array()));
			}
			$this->ppisClearAlreadySaved(null);
			$query = $this->db->query("SELECT id, docket_no, field_office_id, field_office, full_name, ppis_type, reason, updated_at FROM ppis_retry WHERE status = 'failed' ORDER BY updated_at DESC, id DESC");
			$rows = $query ? $query->result_array() : array();
			return json_encode(array('status' => 'SUCCESS', 'rows' => $rows));
		}

		public function ppisRetryFailed($payload) {
			if (!$this->ppisEnsureRetryTable()) {
				return json_encode(array('status' => 'FAILED', 'message' => 'The retry list could not be opened.', 'sent' => 0, 'failed' => 0, 'left' => 0));
			}
			$ids = array();
			$sendAll = is_object($payload) && !empty($payload->all);
			if (is_object($payload) && isset($payload->ids) && is_array($payload->ids)) {
				foreach ($payload->ids as $id) {
					if (is_numeric($id) && (int) $id > 0) {
						$ids[] = (int) $id;
					}
				}
			}
			if (!$sendAll && !$ids) {
				return json_encode(array('status' => 'FAILED', 'message' => 'Choose a docket to send.', 'sent' => 0, 'failed' => 0, 'left' => 0));
			}
			$already = $this->ppisClearAlreadySaved($sendAll ? null : $ids);
			if ($sendAll) {
				$query = $this->db->query("SELECT id, payload FROM ppis_retry WHERE status = 'failed' ORDER BY updated_at ASC, id ASC");
			} else {
				$query = $this->db->query("SELECT id, payload FROM ppis_retry WHERE status = 'failed' AND id IN (".implode(',', $ids).") ORDER BY id ASC");
			}
			$rows = $query ? $query->result_array() : array();
			if (!$rows) {
				$message = $already > 0 ? ($already.' already in PPIS.') : 'Nothing is waiting.';
				return json_encode(array('status' => 'SUCCESS', 'message' => $message, 'sent' => $already, 'failed' => 0, 'left' => 0));
			}
			$left = 0;
			if (count($rows) > 40) {
				$left = count($rows) - 40;
				$rows = array_slice($rows, 0, 40);
			}
			$items = array();
			$kept = array();
			foreach ($rows as $row) {
				$decoded = json_decode($row['payload'], true);
				if (!is_array($decoded)) {
					$this->db->query("UPDATE ppis_retry SET reason = ?, updated_at = NOW() WHERE id = ?", array('The saved docket could not be read.', (int) $row['id']));
					continue;
				}
				$items[] = $decoded;
				$kept[] = $row;
			}
			if (!$kept) {
				return json_encode(array('status' => 'FAILED', 'message' => 'The saved dockets could not be read.', 'sent' => 0, 'failed' => 0, 'left' => $left));
			}
			$this->ppisCurlTimeout = 15;
			$ch = $this->ppisOpen('/ppis/create-batch');
			$sent = 0;
			$failed = 0;
			try {
				if ($ch === false) {
					$message = 'PPIS did not respond. These dockets are still waiting.';
					if ($already > 0) {
						$message = $already.' already in PPIS. '.$message;
					}
					return json_encode(array('status' => 'FAILED', 'message' => $message, 'sent' => $already, 'failed' => count($kept), 'left' => $left));
				}
				curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(array('items' => $items)));
				$body = curl_exec($ch);
				$errno = curl_errno($ch);
				$http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
				$parsed = $this->ppisBatchResults($body, count($kept));
				if ($errno || $http < 200 || $http >= 300 || $parsed === null) {
					log_message('error', 'PPIS retry batch HTTP '.$http.' curl '.$errno.' body '.$body);
					$checkRows = array();
					foreach ($kept as $i => $keptRow) {
						$payload = $items[$i];
						$checkRows[] = array(
							'id' => (int) $keptRow['id'],
							'docket_no' => isset($payload['docketNumber']) ? $payload['docketNumber'] : '',
							'field_office_id' => isset($payload['fieldOfficeId']) ? $payload['fieldOfficeId'] : '',
							'ppis_type' => isset($payload['type']) ? $payload['type'] : '',
						);
					}
					$saved = $this->ppisClearRows($checkRows);
					$still = count($kept) - $saved;
					$message = 'PPIS did not respond. These dockets are still waiting.';
					if ($saved > 0) {
						$message = ($already + $saved).' already in PPIS.';
						if ($still > 0) {
							$message .= ' '.$still.' still waiting.';
						}
					}
					return json_encode(array(
						'status' => $still > 0 ? 'FAILED' : 'SUCCESS',
						'message' => $message,
						'sent' => $already + $saved,
						'failed' => $still,
						'left' => $left,
					));
				}
				foreach ($parsed as $i => $row) {
					$ok = $row['action'] === 'CREATED' || $row['action'] === 'RECLASSIFIED' || $row['action'] === 'SKIPPED';
					if ($ok) {
						$sent++;
						$this->db->query("UPDATE ppis_retry SET status = 'sent', reason = '', updated_at = NOW() WHERE id = ?", array((int) $kept[$i]['id']));
					} else {
						$failed++;
						$reason = $row['message'] !== '' ? $row['message'] : 'PPIS rejected the docket';
						$this->db->query("UPDATE ppis_retry SET reason = ?, updated_at = NOW() WHERE id = ?", array(substr($reason, 0, 500), (int) $kept[$i]['id']));
					}
				}
			} finally {
				if ($ch !== false) {
					curl_close($ch);
				}
				$this->ppisCurlTimeout = 20;
			}
			$message = '';
			if ($already > 0) {
				$message = $already.' already in PPIS.';
			}
			if ($sent > 0) {
				$message .= ($message === '' ? '' : ' ').$sent.' sent to PPIS.';
			}
			if ($message === '') {
				$message = '0 sent to PPIS.';
			}
			$sent += $already;
			if ($failed > 0) {
				$message .= ' '.$failed.' still waiting.';
			}
			if ($left > 0) {
				$message .= ' '.$left.' more can be sent on the next click.';
			}
			return json_encode(array('status' => 'SUCCESS', 'message' => $message, 'sent' => $sent, 'failed' => $failed, 'left' => $left));
		}

		private function carryOverApplyOutcome($runId, $outcome, $finished) {
			return $this->carryOverWithGate(function ($gate) use ($runId, $outcome, $finished) {
				$runs = $this->carryOverLoadGateRuns($gate);
				$now = time();
				$fresh = isset($runs[$runId]) ? $runs[$runId] : $this->carryOverNormalizeRun($this->loadCarryOverRun($runId));
				if (!$fresh) {
					$fresh = $outcome['run'];
				}
				$worked = $outcome['run'];
				$fresh['cursor'] = $worked['cursor'];
				$fresh['done_steps'] = $worked['done_steps'];
				$fresh['ppis'] = $worked['ppis'];
				$fresh['ppis_misses'] = $worked['ppis_misses'];
				$fresh['ppis_fail_streak'] = isset($worked['ppis_fail_streak']) ? (int) $worked['ppis_fail_streak'] : 0;
				$fresh['ppis_stopped'] = !empty($worked['ppis_stopped']);
				$fresh['ppis_ready'] = $worked['ppis_ready'];
				$fresh['ppis_hold_until'] = isset($worked['ppis_hold_until']) ? (int) $worked['ppis_hold_until'] : 0;
				$fresh['ppis_batch_tries'] = isset($worked['ppis_batch_tries']) ? (int) $worked['ppis_batch_tries'] : 0;
				$fresh['ppis_confirming'] = isset($worked['ppis_confirming']) ? (int) $worked['ppis_confirming'] : 0;
				$fresh['ppis_confirm_deadline'] = isset($worked['ppis_confirm_deadline']) ? (int) $worked['ppis_confirm_deadline'] : 0;
				$fresh['ppis_confirm_reason'] = isset($worked['ppis_confirm_reason']) ? (string) $worked['ppis_confirm_reason'] : '';
				$fresh['lists'] = $worked['lists'];
				$fresh['tick'] = $worked['tick'];
				$fresh['status'] = $worked['status'];
				$fresh['only_step'] = $worked['only_step'];
				$fresh['active'] = null;
				$fresh['touched_at'] = $now;
				$runs[$runId] = $fresh;
				if ($finished || (isset($fresh['status']) && $fresh['status'] === 'finished')) {
					$fresh['status'] = 'finished';
					$runs[$runId] = $fresh;
					$gate = Carry_over_state::release($gate, $runId);
				} else {
					list($gate, $runs) = Carry_over_state::clearActive($gate, $runs, $runId, $now);
					$runs[$runId] = $fresh;
				}
				return array('gate' => $gate, 'saveRuns' => $runs, 'run' => $fresh);
			});
		}

		private function carryOverEnqueue($form, $payload, $next, $step, $runId, $only) {
			return $this->carryOverLine($form, $payload, $next, $step, $runId, $only, true);
		}

		private function carryOverLine($form, $payload, $next, $step, $runId, $only, $create) {
			$plan = $this->carryOverPlan($form);
			$locked = $this->carryOverWithGate(function ($gate) use ($form, $payload, $next, $step, $runId, $only, $create, $plan) {
				$runs = $this->carryOverLoadGateRuns($gate);
				$now = time();
				list($gate, $runs) = Carry_over_state::reap($gate, $runs, $now);
				$prepared = $this->carryOverPrepareRun($gate, $runs, $form, $payload, $next, $step, $runId, $only, $create);
				if (isset($prepared['error'])) {
					return array('gate' => $gate, 'saveRuns' => $runs, 'error' => $prepared['error']);
				}
				$run = $prepared['run'];
				if (isset($run['status']) && $run['status'] === 'cancelled') {
					return array('gate' => $gate, 'saveRuns' => $runs, 'out' => 'cancelled', 'run' => $run, 'ready' => false);
				}
				list($ignoredDone, $ignoredTotal, $finished) = Carry_over_state::progress($run, count($plan));
				if ($finished) {
					$run['status'] = 'finished';
					$gate = Carry_over_state::release($gate, $runId);
					$runs[$runId] = $run;
					return array('gate' => $gate, 'saveRuns' => $runs, 'out' => 'done', 'run' => $run, 'ready' => false);
				}
				$decision = Carry_over_state::lineUp($gate, $runs, $runId, $run, $now);
				return array(
					'gate' => $decision['gate'],
					'saveRuns' => $decision['runs'],
					'out' => $decision['type'],
					'run' => $decision['run'],
					'ready' => $decision['ready'],
				);
			});
			if (isset($locked['error']) && !isset($locked['run'])) {
				return $this->carryOverFail($locked['error']);
			}
			if (!isset($locked['out'])) {
				return $this->carryOverFail(isset($locked['error']) ? $locked['error'] : 'Carry over could not continue this run. Tables that already finished were saved.');
			}
			if ($locked['out'] === 'busy-office') {
				return $this->carryOverBusy('office', 'A carry over for this field office is already in progress.', $locked['run'], $plan);
			}
			if ($locked['out'] === 'cancelled') {
				return json_encode(array(
					'status' => 'CANCELLED',
					'message' => 'This office left the line. The form is New again.',
					'finished' => false,
					'ready' => false,
				));
			}
			if ($locked['out'] === 'done' || $locked['out'] === 'finished') {
				return json_encode($this->carryOverView($plan, $locked['run'], $locked['gate'], $runId, false));
			}
			$body = $this->carryOverView($plan, $locked['run'], $locked['gate'], $runId, false);
			$body['ready'] = !empty($locked['ready']);
			return json_encode($body);
		}

		private function carryOverChunk($form, $payload, $next, $step, $runId, $offset, $only) {
			$plan = $this->carryOverPlan($form);
			$locked = $this->carryOverWithGate(function ($gate) use ($form, $payload, $next, $step, $runId, $offset, $only, $plan) {
				$runs = $this->carryOverLoadGateRuns($gate);
				$now = time();
				list($gate, $runs) = Carry_over_state::reap($gate, $runs, $now);
				$prepared = $this->carryOverPrepareRun($gate, $runs, $form, $payload, $next, $step, $runId, $only, true);
				if (isset($prepared['error'])) {
					return array('gate' => $gate, 'saveRuns' => $runs, 'error' => $prepared['error']);
				}
				$run = $prepared['run'];
				if (isset($run['status']) && $run['status'] === 'cancelled') {
					return array('gate' => $gate, 'saveRuns' => $runs, 'out' => 'cancelled', 'run' => $run);
				}
				list($done, $total, $finished) = Carry_over_state::progress($run, count($plan));
				if ($finished) {
					$run['status'] = 'finished';
					$gate = Carry_over_state::release($gate, $runId);
					$runs[$runId] = $run;
					return array('gate' => $gate, 'saveRuns' => $runs, 'out' => 'done', 'run' => $run);
				}
				if (!Carry_over_state::matchesCursor($run, $step, $offset)) {
					$run['touched_at'] = $now;
					if (isset($runs[$runId]) || $this->loadCarryOverRun($runId)) {
						$runs[$runId] = $run;
					}
					return array('gate' => $gate, 'saveRuns' => $runs, 'out' => 'sync', 'run' => $run);
				}
				$decision = Carry_over_state::admit($gate, $runs, $runId, $run, $now);
				return array(
					'gate' => $decision['gate'],
					'saveRuns' => $decision['runs'],
					'out' => $decision['type'],
					'run' => $decision['run'],
					'position' => $decision['position'],
				);
			});
			if (isset($locked['error']) && !isset($locked['run'])) {
				return $this->carryOverFail($locked['error']);
			}
			if (!isset($locked['out'])) {
				return $this->carryOverFail(isset($locked['error']) ? $locked['error'] : 'Carry over could not start. Try again.');
			}
			$run = $locked['run'];
			if ($locked['out'] === 'busy-office') {
				return $this->carryOverBusy('office', 'A carry over for this field office is already in progress.', $run, $plan);
			}
			if ($locked['out'] === 'busy-active') {
				return $this->carryOverBusy('active', 'Carry over is still working on this table.', $run, $plan);
			}
			if ($locked['out'] === 'cancelled') {
				return json_encode(array(
					'status' => 'CANCELLED',
					'message' => 'This office left the line. The form is New again.',
					'finished' => false,
				));
			}
			if ($locked['out'] === 'queued') {
				return $this->carryOverQueued($run, $plan, $locked['position']);
			}
			if ($locked['out'] === 'done' || $locked['out'] === 'sync') {
				return json_encode($this->carryOverView($plan, $run, $locked['gate'], $runId, true));
			}
			$outcome = $this->carryOverDoUnit($payload, $run, $plan);
			if (!empty($outcome['failed'])) {
				$failedLock = $this->carryOverWithGate(function ($gate) use ($runId) {
					$runs = $this->carryOverLoadGateRuns($gate);
					$now = time();
					list($gate, $runs) = Carry_over_state::clearActive($gate, $runs, $runId, $now);
					return array('gate' => $gate, 'saveRuns' => $runs);
				});
				$saved = isset($run['done_steps']) ? $run['done_steps'] : array();
				return json_encode(array(
					'status' => 'FAILED',
					'message' => 'Carry over failed at '.$plan[(int) $outcome['labelStep']]['label'].'.'.$this->carryOverSavedSentence($plan, $saved, $run['next']),
					'label' => $plan[(int) $outcome['labelStep']]['label'],
					'step' => (int) $run['cursor']['step'],
					'offset' => (int) $run['cursor']['offset'],
					'done' => count($saved),
					'total' => count($plan),
					'finished' => false,
					'tableFinished' => false,
				));
			}
			list($doneCount, $totalCount, $finished) = Carry_over_state::progress($outcome['run'], count($plan));
			$applied = $this->carryOverApplyOutcome($runId, $outcome, $finished);
			if (isset($applied['error'])) {
				return $this->carryOverFail($applied['error']);
			}
			return json_encode($this->carryOverView($plan, $applied['run'], $applied['gate'], $runId, true, $outcome['labelStep']));
		}

		private function runManualChunk($form, $step, $payload) {
			if (!is_object($payload)) {
				$payload = new stdClass();
			}
			if (!isset($payload->field_office) && isset($_GET['field'])) {
				$payload->field_office = $_GET['field'];
			}
			if (!isset($payload->Y_M) && isset($_GET['date'])) {
				$payload->Y_M = $_GET['date'];
			}
			if (!isset($payload->officeId) && isset($_GET['officeId'])) {
				$payload->officeId = $_GET['officeId'];
			}
			if (!isset($payload->runId) && isset($_GET['runId'])) {
				$payload->runId = $_GET['runId'];
			}
			if (!isset($payload->step)) {
				$payload->step = $step;
			}
			if (!isset($payload->offset)) {
				$payload->offset = isset($_GET['offset']) ? $_GET['offset'] : 0;
			}
			$payload->onlyStep = $step;
			return $this->runCarryOver($form, $payload);
		}

		private function runCarryOver($form, $payload) {
			$this->carryOverKeep = false;
			$this->ppisCarryOverQueue = array();
			$this->carryListOnly = false;
			$this->carryInsertOnly = false;
			if (!is_object($payload)) {
				return $this->carryOverFail('The carry over request is not valid.');
			}
			if (isset($payload->action) && $payload->action === 'rollback') {
				return json_encode(array(
					'status' => 'KEPT',
					'message' => 'Completed tables were kept.',
				));
			}
			if (!isset($payload->field_office) || trim((string) $payload->field_office) === '' || !isset($payload->Y_M)) {
				return $this->carryOverFail('The carry over request is missing the field office or month.');
			}
			$payload->field_office = $this->carryOfficeName($payload->field_office);
			if ($payload->field_office === '') {
				return $this->carryOverFail('Choose one field office before carry over.');
			}
			if (isset($payload->officeId)) {
				$payload->officeId = $this->carryOfficeKey($payload->officeId);
			}
			$payload->Y_M = trim((string) $payload->Y_M);
			$next = $this->carryOverNextMonth($payload->Y_M);
			if ($next === null) {
				return $this->carryOverFail('The encoding month is not valid.');
			}
			$plan = $this->carryOverPlan($form);
			$runId = isset($payload->runId) ? (string) $payload->runId : '';
			if ($this->carryOverRunPath($runId) === null) {
				return $this->carryOverFail('The carry over run is not valid.');
			}
			if (!isset($payload->step) || is_bool($payload->step) || !is_numeric($payload->step) || (int) $payload->step != $payload->step) {
				return $this->carryOverFail('The carry over step is not valid.');
			}
			$step = (int) $payload->step;
			if ($step < 0 || $step >= count($plan)) {
				return $this->carryOverFail('The carry over step is not valid.');
			}
			$only = $this->carryOverReadOnlyStep($payload, $plan);
			if ($only === false) {
				return $this->carryOverFail('The carry over step is not valid.');
			}
			$offset = $this->carryOverReadOffset($payload);
			if ($offset === false) {
				return $this->carryOverFail('The carry over step is not valid.');
			}
			$action = isset($payload->action) ? (string) $payload->action : '';
			if ($action === 'cancel') {
				return $this->carryOverCancel($form, $payload, $next, $step, $runId, $only);
			}
			if ($action === 'status') {
				return $this->carryOverStatus($form, $payload, $next, $step, $runId, $only);
			}
			if ($action === 'enqueue') {
				return $this->carryOverEnqueue($form, $payload, $next, $step, $runId, $only);
			}
			@set_time_limit(Carry_over_state::$execLimit);
			@ini_set('max_execution_time', (string) Carry_over_state::$execLimit);
			return $this->carryOverChunk($form, $payload, $next, $step, $runId, $offset, $only);
		}

		public function migrate_trigger($payload){
			return $this->runCarryOver('F5', $payload);
		}

		private function ppis_base_url(){
			$configured = $this->config->item('ppis_path');
			if (!empty($configured)) {
				return rtrim($configured, '/');
			}
			return 'http://127.0.0.1:8000';
		}

		private function carryOfficeName($name) {
			$name = trim((string) $name);
			if ($name === '' || strcasecmp($name, 'ALL') === 0 || strcasecmp($name, 'null') === 0 || strcasecmp($name, 'undefined') === 0) {
				return '';
			}
			return $name;
		}

		private function carryOfficeKey($id) {
			$id = preg_replace('/[^A-Za-z0-9_-]/', '', trim((string) $id));
			if ($id === '' || strcasecmp($id, 'ALL') === 0 || $id === '0' || strcasecmp($id, 'null') === 0 || strcasecmp($id, 'undefined') === 0) {
				return '';
			}
			return $id;
		}

		private function resolveF5T1OfficeId($value, $fallbackOfficeId){
			if (isset($value['field_office_id'])) {
				$own = $this->carryOfficeKey($value['field_office_id']);
				if ($own !== '') {
					return $own;
				}
			}
			return $this->carryOfficeKey($fallbackOfficeId);
		}

		private function ppisOpen($path = '/ppis/create') {
			$ch = curl_init($this->ppis_base_url().$path);
			if ($ch === false) {
				return false;
			}
			curl_setopt($ch, CURLOPT_POST, true);
			curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
			curl_setopt($ch, CURLOPT_TIMEOUT, $this->ppisCurlTimeout);
			curl_setopt($ch, CURLOPT_TCP_KEEPALIVE, 1);
			return $ch;
		}

		private function ppisPost($ch, $built) {
			curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($built['payload']));
			$body = curl_exec($ch);
			$errno = curl_errno($ch);
			$http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
			$seconds = (float) curl_getinfo($ch, CURLINFO_TOTAL_TIME);
			if ($errno || $http < 200 || $http >= 300) {
				log_message('error', $built['label'].' '.$built['docket'].' HTTP '.$http.' curl '.$errno.' body '.$body);
				return array('ok' => false, 'seconds' => $seconds);
			}
			return array('ok' => true, 'seconds' => $seconds);
		}

		private function ppisCarryItem($item) {
			if (!is_array($item) || count($item) < 3) {
				log_message('error', 'PPIS carry-over skipped, missing office or docket: ');
				return null;
			}
			if ($item[0] === 't1') {
				return $this->f5t1PpisBody($item[1], $item[2]);
			}
			return $this->f5t5PpisBody($item[1], $item[2]);
		}

		private function f5t1PpisBody($value, $officeId) {
			$docketNo = isset($value['docket_no']) ? $value['docket_no'] : '';
			$officeId = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $officeId);
			if ($docketNo === '' || $officeId === '') {
				log_message('error', 'PPIS carry-over skipped, missing office or docket: '.$docketNo);
				return null;
			}
			return array(
				'docket' => $docketNo,
				'label' => 'PPIS carry-over failed for',
				'payload' => array(
					'clientType' => 'PROBATIONER',
					'docketNumber' => $docketNo,
					'fullName' => isset($value['petitioner']) ? $value['petitioner'] : '',
					'firstName' => null,
					'middleName' => null,
					'lastName' => null,
					'suffixName' => null,
					'receivedDateByPPO' => isset($value['date_rcv']) ? $value['date_rcv'] : null,
					'fieldOfficeId' => $officeId,
					'investigatingOfficer' => isset($value['investigating_officer']) ? $value['investigating_officer'] : '',
					'manualDocket' => false,
					'createdBy' => '0',
					'type' => 'PIS_INV_CARRY_OVER',
				),
			);
		}

		private function f5t5PpisBody($value, $officeId) {
			$docketNo = isset($value['docket_no']) ? $value['docket_no'] : '';
			$officeId = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $officeId);
			if ($docketNo === '' || $officeId === '') {
				log_message('error', 'PPIS courtesy carry-over skipped, missing office or docket: '.$docketNo);
				return null;
			}
			return array(
				'docket' => $docketNo,
				'label' => 'PPIS courtesy carry-over failed for',
				'payload' => array(
					'clientType' => 'PROBATIONER',
					'docketNumber' => $docketNo,
					'fullName' => isset($value['petitioner']) ? $value['petitioner'] : '',
					'firstName' => null,
					'middleName' => null,
					'lastName' => null,
					'suffixName' => null,
					'receivedDateByPPO' => isset($value['received_date']) ? $value['received_date'] : null,
					'fieldOfficeId' => $officeId,
					'investigatingOfficer' => isset($value['investigating_officer']) ? $value['investigating_officer'] : '',
					'referringOfficeId' => isset($value['referring_office']) ? $value['referring_office'] : '',
					'remarks' => isset($value['reasons']) ? $value['reasons'] : '',
					'manualDocket' => false,
					'createdBy' => '0',
					'type' => 'PIS_CSINV_CARRY_OVER',
				),
			);
		}

		private function pushF5T1CarryOverToPpis($value, $officeId){
			if ($this->carryOverKeep) {
				$this->ppisCarryOverQueue[] = array('t1', $value, $officeId);
				return true;
			}
			$built = $this->f5t1PpisBody($value, $officeId);
			if ($built === null) {
				return false;
			}
			$ch = $this->ppisOpen();
			if ($ch === false) {
				log_message('error', 'PPIS carry-over failed for '.$built['docket'].' HTTP 0 curl 0 body ');
				$officeName = (is_array($value) && isset($value['field_office'])) ? $value['field_office'] : '';
				$this->ppisSaveRetry($built, 'PPIS did not respond', $officeName);
				return false;
			}
			$result = $this->ppisPost($ch, $built);
			curl_close($ch);
			if (empty($result['ok'])) {
				$officeName = (is_array($value) && isset($value['field_office'])) ? $value['field_office'] : '';
				$this->ppisSaveRetry($built, 'PPIS did not accept the docket', $officeName);
			}
			return $result['ok'];
		}

		private function pushF5T5CarryOverToPpis($value, $officeId){
			if ($this->carryOverKeep) {
				$this->ppisCarryOverQueue[] = array('t5', $value, $officeId);
				return true;
			}
			$built = $this->f5t5PpisBody($value, $officeId);
			if ($built === null) {
				return false;
			}
			$ch = $this->ppisOpen();
			if ($ch === false) {
				log_message('error', 'PPIS courtesy carry-over failed for '.$built['docket'].' HTTP 0 curl 0 body ');
				$officeName = (is_array($value) && isset($value['field_office'])) ? $value['field_office'] : '';
				$this->ppisSaveRetry($built, 'PPIS did not respond', $officeName);
				return false;
			}
			$result = $this->ppisPost($ch, $built);
			curl_close($ch);
			if (empty($result['ok'])) {
				$officeName = (is_array($value) && isset($value['field_office'])) ? $value['field_office'] : '';
				$this->ppisSaveRetry($built, 'PPIS did not accept the docket', $officeName);
			}
			return $result['ok'];
		}

		private function carrySql($value) {
			return $this->db->escape_str((string) $value);
		}

		public function migrate_f5t1_v2($payload){
			if ($this->carryInsertOnly) {
				$field_office = $payload->field_office;
				$Y_M = $payload->Y_M;
				$fallbackOfficeId = (isset($payload->officeId) && $payload->officeId !== '') ? $payload->officeId : '';
				$curr_date = strtotime(date($Y_M."-01"));
				$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
				$result = $this->carryInsertRows;
				goto carry_insert_migrate_f5t1_v2;
			}

			$field_office = $payload->field_office;
			$Y_M = $payload->Y_M;
			$datenow = date("Y-m-d H:i:s");
			$fallbackOfficeId = (isset($payload->officeId) && $payload->officeId !== '') ? $payload->officeId : '';
			$officeSql = $this->db->escape_str((string) $field_office);
			$monthSql = $this->db->escape_str((string) $Y_M);

			// echo "\nTransferring to F5 T1 Started....";
			//F5 T2 (INSERT TO T1)
			$query = $this->db->query("SELECT docket_no,petitioner_name as `petitioner`,received_date as `date_rcv`,investigating_officer_name as `investigating_officer`,field_office,field_office_id FROM F5T2_RCV WHERE field_office = '".$officeSql."' and Y_M = '".$monthSql."' AND status = 1");

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}

			$query = $this->db->query("SELECT docket_no,petitioner,date_rcv,investigating_officer,field_office,field_office_id FROM F5T1 WHERE field_office = '".$officeSql."' and Y_M = '".$monthSql."' AND status = 1");

			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}

			// var_dump($array1);
			// exit();
			//F5 T2 (INSERT TO T1)
			$query = $this->db->query("SELECT docket_no,petitioner_name as `petitioner` FROM F5T2_ACTED WHERE field_office = '".$officeSql."' and Y_M = '".$monthSql."' AND status = 1");

			$array2 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array2, $value);
					}
					
				}
			}
			$query = $this->db->query("SELECT docket_no,petitioner_name as `petitioner` FROM F5T2_NOTACTED WHERE field_office = '".$officeSql."' and Y_M = '".$monthSql."' AND status = 1");

			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array2, $value);
					}
					
				}
			}
			#var_dump($array2);

			$result = $this->check_diff_multi($array1, $array2);
			
			$curr_date = strtotime(date($Y_M."-01"));
			#echo $curr_date;
			$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
			// echo "\nTransferring to date: ".$date_transfer."\n";

			#var_dump($result);

			if ($this->carryListOnly) {
				$this->carryListed = array_values($result);
				return;
			}
			carry_insert_migrate_f5t1_v2:
			foreach($result as $key => $value){
				$officeId = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $this->resolveF5T1OfficeId($value, $fallbackOfficeId));
				if ($officeId !== '') {
					$value['field_office_id'] = $officeId;
				}
				$query_check = $this->db->query("SELECT docket_no FROM F5T1 WHERE field_office = '".$this->db->escape_str((string) $field_office)."' and docket_no ='".$this->db->escape_str((string) $value['docket_no'])."' and Y_M = '".$this->db->escape_str((string) $date_transfer)."'");

				if($query_check){
					if($query_check->num_rows() > 0){
						// echo "\n".$value['docket_no']." ALREADY EXISTS...";
						$this->pushF5T1CarryOverToPpis($value, $officeId);
					}else{
						//INSERT
						// echo "\nINSERTING ".$value['docket_no']."...";

						// $sql = "INSERT INTO F5T1 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', petitioner = '".$value['petitioner']."',docket_no='".$value['docket_no']."', date_rcv = '".$value['date_rcv'] ."' , investigating_officer='".$value['investigating_officer']."', status=1,source=2,created_by=0";
						// #echo $sql;
						// $query_insert = $this->db->query($sql);
						
						$sql = "INSERT INTO F5T1 SET field_office = '".$this->db->escape_str((string) $field_office)."', Y_M = '".$this->db->escape_str((string) $date_transfer)."', docket_no='".$this->db->escape_str((string) $value['docket_no'])."', date_rcv = '".$this->db->escape_str((string) $value['date_rcv'])."'";

						$optionalFields = [
						    'petitioner',
						    'investigating_officer',
						    'field_office_id'
						];

						foreach ($optionalFields as $field) {
						    if (isset($value[$field]) && $value[$field] !== '') {
						        $sql .= ", $field = '".$this->db->escape_str((string) $value[$field])."'";
						    }
						}

						$sql .= ", status = 1, source = 2, created_by = 0";
						#echo $sql;
						$query_insert = $this->db->query($sql);
						if ($query_insert) {
							$this->pushF5T1CarryOverToPpis($value, $officeId);
						}

					}
				}
			}
			// echo "\n\nTransferring to F5 T1 Done....";
		}
		public function migrate_f5t3_v2($payload){

			$field_office = $payload->field_office;
			$Y_M = $payload->Y_M;
			$curr_date = strtotime(date($Y_M."-01"));
			$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
			$phase = (int) $this->carryPhase;
			$full = !$this->carryListOnly && !$this->carryInsertOnly;

			if ($phase === 0 || $full) {
				if ($this->carryInsertOnly && $phase === 0) {
					$array1 = $this->carryInsertRows;
				} else {
					$array1 = array();
					$query = $this->db->query("SELECT * FROM F5T2_ACTED WHERE field_office = '".$this->carrySql($field_office)."' and transfer_date is NULL and Y_M = '".$this->carrySql($Y_M)."' AND status = 1");
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
						}
					}
				}
				if ($this->carryListOnly && $phase === 0) {
					$this->carryListed = array_values($array1);
					return;
				}
				foreach($array1 as $key => $value){
					$query_check = $this->db->query("SELECT docket_no FROM F5T3 WHERE field_office = '".$this->carrySql($field_office)."' and docket_no ='".$this->carrySql($value['docket_no'])."' and Y_M = '".$this->carrySql($date_transfer)."'");
					if($query_check){
						if($query_check->num_rows() > 0){
						}else{
							$query_check2 = $this->db->query("SELECT docket_no FROM F5T4 WHERE field_office = '".$this->carrySql($field_office)."' and docket_no ='".$this->carrySql($value['docket_no'])."' and Y_M = '".$this->carrySql($Y_M)."' AND status = 1");
							if($query_check2){
								if($query_check2->num_rows() > 0){
								}else{
									$datenow = date("Y-m-d H:i:s");
									$sql = "INSERT INTO F5T3 SET field_office = '".$this->carrySql($field_office)."', Y_M = '".$this->carrySql($date_transfer)."', petitioner = '".$this->carrySql($value['petitioner_name'])."',docket_no='".$this->carrySql($value['docket_no'])."', psir_rec = '".$this->carrySql($value['ppo_recommendation'])."' ,psir_date = '".$this->carrySql($value['psir_date'])."' ,manifest = '".$this->carrySql($value['manifest_date'])."' , investigating_officer=NULL, status=1,source=2,created_by=0,created_date='".$datenow."'";
									$query_insert = $this->db->query($sql);
								}
							}
						}
					}
				}
				if ($phase === 0 && !$full) {
					return;
				}
			}

			if ($this->carryInsertOnly && $phase === 1) {
				$result = $this->carryInsertRows;
			} else {
				$array1 = array();
				$query = $this->db->query("SELECT * FROM F5T3 WHERE field_office = '".$this->carrySql($field_office)."' and Y_M = '".$this->carrySql($Y_M)."' AND status = 1");
				if($query){
					if($query->num_rows() > 0){
						$data = $query->result_array();
						foreach ($data as $key => $value) {
							array_push($array1, $value);
						}
					}
				}
				$array2 = array();
				$query = $this->db->query("SELECT * FROM F5T4 WHERE field_office = '".$this->carrySql($field_office)."' and Y_M = '".$this->carrySql($Y_M)."' AND status = 1");
				if($query){
					if($query->num_rows() > 0){
						$data = $query->result_array();
						foreach ($data as $key => $value) {
							array_push($array2, $value);
						}
					}
				}
				$result = $this->check_diff_multi($array1, $array2);
			}
			if ($this->carryListOnly && $phase === 1) {
				$this->carryListed = array_values($result);
				return;
			}
			foreach($result as $key => $value){
				$query_check = $this->db->query("SELECT docket_no FROM F5T3 WHERE field_office = '".$this->carrySql($field_office)."' and docket_no ='".$this->carrySql($value['docket_no'])."' and Y_M = '".$this->carrySql($date_transfer)."'");
				if($query_check){
					if($query_check->num_rows() > 0){
					}else{
						$sql = "INSERT INTO F5T3 SET field_office = '".$this->carrySql($field_office)."', Y_M = '".$this->carrySql($date_transfer)."', petitioner = '".$this->carrySql($value['petitioner'])."',docket_no='".$this->carrySql($value['docket_no'])."', psir_rec = '".$this->carrySql($value['psir_rec'])."' ,psir_date = '".$this->carrySql($value['psir_date'])."' ,manifest = '".$this->carrySql($value['manifest'])."' , investigating_officer='".$this->carrySql($value['investigating_officer'])."', status=1,source=2,created_by=0";
						$query_insert = $this->db->query($sql);
					}
				}
			}
		}
		public function migrate_f5t5_v2($payload){
			if ($this->carryInsertOnly) {
				$field_office = $payload->field_office;
				$Y_M = $payload->Y_M;
				$fallbackOfficeId = (isset($payload->officeId) && $payload->officeId !== '') ? $payload->officeId : '';
				$curr_date = strtotime(date($Y_M."-01"));
				$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
				$result = $this->carryInsertRows;
				goto carry_insert_migrate_f5t5_v2;
			}

			$field_office = $payload->field_office;
			$Y_M = $payload->Y_M;
			$datenow = date("Y-m-d H:i:s");
			$fallbackOfficeId = (isset($payload->officeId) && $payload->officeId !== '') ? $payload->officeId : '';
				//F5 T5 & T6
			// echo "\n\nTransferring to F5 T5 Started....";

			$curr_date = strtotime(date($Y_M."-01"));
			#echo $curr_date;
			$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
			// echo "\nTransferring to date: ".$date_transfer."\n";

			$query = $this->db->query("SELECT docket_no,petitioner,received_date ,investigating_officer,field_office,field_office_id,referring_office,reasons FROM F5T5 WHERE field_office = '".$this->carrySql($field_office)."' and Y_M = '".$this->carrySql($Y_M)."' AND status = 1");

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}



			$query = $this->db->query("SELECT docket_no,petitioner,received_date ,investigating_officer,field_office,field_office_id,referring_office,reasons FROM F5T6_RCV WHERE field_office = '".$this->carrySql($field_office)."' and Y_M = '".$this->carrySql($Y_M)."' AND status = 1");

			
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}


			#var_dump($array1);




			$query = $this->db->query("SELECT docket_no,petitioner FROM F5T6_CMPLTD WHERE field_office = '".$this->carrySql($field_office)."' and Y_M = '".$this->carrySql($Y_M)."' AND status = 1");

			$array2 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array2, $value);
					}
					
				}
			}
			#var_dump($array2);
			$result = $this->check_diff_multi($array1, $array2);
			#var_dump($result);


			if ($this->carryListOnly) {
				$this->carryListed = array_values($result);
				return;
			}
			carry_insert_migrate_f5t5_v2:
			foreach($result as $key => $value){
				$officeId = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $this->resolveF5T1OfficeId($value, $fallbackOfficeId));
				if ($officeId !== '') {
					$value['field_office_id'] = $officeId;
				}
				$query_check = $this->db->query("SELECT docket_no FROM F5T5 WHERE field_office = '".$this->carrySql($field_office)."' and docket_no ='".$this->carrySql($value['docket_no'])."' and Y_M = '".$this->carrySql($date_transfer)."'");

				
				if($query_check){
					if($query_check->num_rows() > 0){
						// echo "\n".$value['docket_no']." ALREADY EXISTS...";
						$this->pushF5T5CarryOverToPpis($value, $officeId);
					}else{
						// echo "\nINSERTING ".$value['docket_no']."...";
						$sql = "INSERT INTO F5T5 SET field_office = '".$this->carrySql($field_office)."', Y_M = '".$this->carrySql($date_transfer)."', docket_no='".$this->carrySql($value['docket_no'])."', received_date = '".$this->carrySql($value['received_date'])."'";

						if (isset($value['petitioner'])) {
						    $sql .= ", petitioner = '".$this->carrySql($value['petitioner'])."'";
						}

						if (isset($value['investigating_officer'])) {
						    $sql .= ", investigating_officer='".$this->carrySql($value['investigating_officer'])."'";
						}

						if (isset($value['reasons'])) {
						    $sql .= ", reasons='".$this->carrySql($value['reasons'])."'";
						}

						if (isset($value['field_office_id']) && $value['field_office_id'] !== '') {
						    $sql .= ", field_office_id='".$this->carrySql($value['field_office_id'])."'";
						}

						$sql .= ", referring_office='".$this->carrySql($value['referring_office'])."', status=1, source=2, created_by=0";

						$query_insert = $this->db->query($sql);
						if ($query_insert) {
							$this->pushF5T5CarryOverToPpis($value, $officeId);
						}


					}
				}
			}
			// echo "\n\nTransferring to F5 T5 Done....";
		}
		public function migrate_f5t7_v2($payload){
			if ($this->carryInsertOnly) {
				$field_office = $payload->field_office;
				$Y_M = $payload->Y_M;
				$fallbackOfficeId = (isset($payload->officeId) && $payload->officeId !== '') ? $payload->officeId : '';
				$curr_date = strtotime(date($Y_M."-01"));
				$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
				$result = $this->carryInsertRows;
				goto carry_insert_migrate_f5t7_v2;
			}

			$field_office = $payload->field_office;
			$Y_M = $payload->Y_M;
			$datenow = date("Y-m-d H:i:s");

			//F5T7(FEB) = F5T7(JAN) + F5T8(JAN) - F5T11 (JAN)
			// echo "\n\nTransferring to F5 T7 Started....";
			$curr_date = strtotime(date($Y_M."-01"));
			#echo $curr_date;
			$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
			// echo "\nTransferring to date: ".$date_transfer."\n";

			$query = $this->db->query("SELECT * FROM F5T7 WHERE field_office = '".$this->carrySql($field_office)."' and Y_M = '".$this->carrySql($Y_M)."' AND status = 1");

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}


			$query = $this->db->query("SELECT * FROM F5T8 WHERE field_office = '".$this->carrySql($field_office)."' and Y_M = '".$this->carrySql($Y_M)."' AND status = 1");

			
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}


			#var_dump($array1);

			$query = $this->db->query("SELECT * FROM F5T11 WHERE field_office = '".$this->carrySql($field_office)."' and disposed_decision != 'Extension of Probation Period' and Y_M = '".$this->carrySql($Y_M)."' AND status = 1");

			$array2 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array2, $value);
					}
					
				}
			}
			#var_dump($array2);
			$result = $this->check_diff_multi($array1, $array2);
			#var_dump($result);
			if ($this->carryListOnly) {
				$this->carryListed = array_values($result);
				return;
			}
			carry_insert_migrate_f5t7_v2:
			foreach($result as $key => $value){
				$query_check = $this->db->query("SELECT docket_no FROM F5T7 WHERE field_office = '".$this->carrySql($field_office)."' and docket_no ='".$this->carrySql($value['docket_no'])."' and Y_M = '".$this->carrySql($date_transfer)."'");

				
				if($query_check){
					if($query_check->num_rows() > 0){
						// echo "\n".$value['docket_no']." ALREADY EXISTS...";
					}else{
						//INSERT
						// echo "\nINSERTING ".$value['docket_no']."...";
						$sql = "INSERT INTO F5T7 SET field_office = '".$this->carrySql($field_office)."', Y_M = '".$this->carrySql($date_transfer)."', docket_no='".$this->carrySql($value['docket_no'])."', probationer = '".$this->carrySql($value['probationer'])."',case_classification='".$this->carrySql($value['case_classification'])."', received_date = '".$this->carrySql($value['received_date'])."' , supervising_officer='".$this->carrySql($value['supervising_officer'])."', probation_start='".$this->carrySql($value['probation_start'])."', probation_end='".$this->carrySql($value['probation_end'])."', status=1,source=2,created_by=0";
						// echo $sql;
						$query_insert = $this->db->query($sql);
						// echo $query_insert;
						// var_dump($query_insert);
						// $error = $this->db->error();
						// echo $error['message'];


					}
				}
			}
			// echo "\n\nTransferring to F5 T7 Done....";
			
		}
		public function migrate_f5t10_v2($payload){
			if ($this->carryInsertOnly) {
				$field_office = $payload->field_office;
				$Y_M = $payload->Y_M;
				$fallbackOfficeId = (isset($payload->officeId) && $payload->officeId !== '') ? $payload->officeId : '';
				$curr_date = strtotime(date($Y_M."-01"));
				$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
				$result = $this->carryInsertRows;
				goto carry_insert_migrate_f5t10_v2;
			}

			$field_office = $payload->field_office;
			$Y_M = $payload->Y_M;
			$datenow = date("Y-m-d H:i:s");
			//F5T10(FEB) = F5T9(JAN) + F5T10(JAN) - F5T11(JAN)
			// echo "\n\nTransferring to F5 T10 Started....";

			$curr_date = strtotime(date($Y_M."-01"));
			#echo $curr_date;
			$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
			// echo "\nTransferring to date: ".$date_transfer."\n";
			$sql = "SELECT * FROM F5T10 WHERE field_office = '".$this->carrySql($field_office)."' and Y_M = '".$this->carrySql($Y_M)."' AND status = 1";
			#echo $sql;
			$query = $this->db->query($sql);

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}

			$query = $this->db->query("SELECT *, disposed_decision as `submitted_decision`,disposed_date as `submitted_date`  FROM F5T9 WHERE field_office = '".$this->carrySql($field_office)."' and Y_M = '".$this->carrySql($Y_M)."' AND status = 1");

			
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}


			$array2 = array();
			$sql = "SELECT * FROM F5T11 WHERE field_office = '".$this->carrySql($field_office)."' and Y_M = '".$this->carrySql($Y_M)."' AND status = 1";
			$query = $this->db->query($sql);

			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array2, $value);
					}
					
				}
			}
			$result = $this->check_diff_multi($array1, $array2);
			
			if ($this->carryListOnly) {
				$this->carryListed = array_values($result);
				return;
			}
			carry_insert_migrate_f5t10_v2:
			foreach($result as $key => $value){
				$query_check = $this->db->query("SELECT docket_no FROM F5T10 WHERE field_office = '".$this->carrySql($field_office)."' and docket_no ='".$this->carrySql($value['docket_no'])."' and Y_M = '".$this->carrySql($date_transfer)."'");

				
				if($query_check){
					if($query_check->num_rows() > 0){
						// echo "\n".$value['docket_no']." ALREADY EXISTS...";
					}else{
						//INSERT
						// echo "\nINSERTING ".$value['docket_no']."...";
						$sql = "INSERT INTO F5T10 SET field_office = '".$this->carrySql($field_office)."', Y_M = '".$this->carrySql($date_transfer)."', probationer = '".$this->carrySql($value['probationer'])."',docket_no='".$this->carrySql($value['docket_no'])."', submitted_decision = '".$this->carrySql($value['submitted_decision'])."' ,submitted_date = '".$this->carrySql($value['submitted_date'])."' ,supervising_officer = '".$this->carrySql($value['supervising_officer'])."', status=1,source=2,created_by=0";
						#echo $sql;
						$query_insert = $this->db->query($sql);


					}
				}
			}
			// echo "\n\nTransferring to F5 T10 Done....";
			//
			
		}
		public function migrate_f5t12_v2($payload){
			if ($this->carryInsertOnly) {
				$field_office = $payload->field_office;
				$Y_M = $payload->Y_M;
				$fallbackOfficeId = (isset($payload->officeId) && $payload->officeId !== '') ? $payload->officeId : '';
				$curr_date = strtotime(date($Y_M."-01"));
				$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
				$result = $this->carryInsertRows;
				goto carry_insert_migrate_f5t12_v2;
			}

			$field_office = $payload->field_office;
			$Y_M = $payload->Y_M;
			$datenow = date("Y-m-d H:i:s");
			//F5 T12 & T13
			// echo "\n\nTransferring to F5 T12 Started....";

			$curr_date = strtotime(date($Y_M."-01"));
			#echo $curr_date;
			$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
			// echo "\nTransferring to date: ".$date_transfer."\n";
			$sql = "SELECT * FROM F5T12 WHERE field_office = '".$this->carrySql($field_office)."' and Y_M = '".$this->carrySql($Y_M)."' AND status = 1";
			#echo $sql;
			$query = $this->db->query($sql);

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}

			$sql = "SELECT * FROM F5T13_RCV WHERE field_office = '".$this->carrySql($field_office)."' and Y_M = '".$this->carrySql($Y_M)."' AND status = 1";
			#echo $sql;
			$query = $this->db->query($sql);

			
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}
			#var_dump($array1);

			$array2 = array();
			$sql = "SELECT * FROM F5T13_TERM WHERE field_office = '".$this->carrySql($field_office)."' and Y_M = '".$this->carrySql($Y_M)."' AND status = 1";
			#echo $sql;
			$query = $this->db->query($sql);

			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array2, $value);
					}
					
				}
			}
			$result = $this->check_diff_multi($array1, $array2);
			
			#var_dump($array2);
			#var_dump($result);
			if ($this->carryListOnly) {
				$this->carryListed = array_values($result);
				return;
			}
			carry_insert_migrate_f5t12_v2:
			foreach($result as $key => $value){
				$query_check = $this->db->query("SELECT docket_no FROM F5T12 WHERE field_office = '".$this->carrySql($field_office)."' and docket_no ='".$this->carrySql($value['docket_no'])."' and Y_M = '".$this->carrySql($date_transfer)."'");

				
				if($query_check){
					if($query_check->num_rows() > 0){
						// echo "\n".$value['docket_no']." ALREADY EXISTS...";
					}else{
						//INSERT
						// echo "\nINSERTING ".$value['docket_no']."...";
						$sql = "INSERT INTO F5T12 SET field_office = '".$this->carrySql($field_office)."', Y_M = '".$this->carrySql($date_transfer)."', probationer = '".$this->carrySql($value['probationer'])."',docket_no='".$this->carrySql($value['docket_no'])."', referral_office = '".$this->carrySql($value['referral_office'])."' ,received_date = '".$this->carrySql($value['received_date'])."' ,case_classification = '".$this->carrySql($value['case_classification'])."' ,supervising_officer = '".$this->carrySql($value['supervising_officer'])."', status=1,source=2,created_by=0";
						#echo $sql;
						$query_insert = $this->db->query($sql);


					}
				}
			}
			// echo "\n\nTransferring to F5 T12 Done....";
			//
			
		}
		
		public function migrate_f5t1($payload){
			return $this->runManualChunk('F5', 0, $payload);
		}
		public function migrate_f5t3($payload){
			return $this->runManualChunk('F5', 1, $payload);
		}
		public function migrate_f5t5($payload){
			return $this->runManualChunk('F5', 2, $payload);
		}
		public function migrate_f5t7($payload){
			return $this->runManualChunk('F5', 3, $payload);
		}
		public function migrate_f5t10($payload){
			return $this->runManualChunk('F5', 4, $payload);
		}
		public function migrate_f5t12($payload){
			return $this->runManualChunk('F5', 5, $payload);
		}

		public function migrate_trigger_f21($payload){
			return $this->runCarryOver('F21', $payload);
		}

		public function migrate_f21t1_v2($payload){
			if ($this->carryInsertOnly) {
				$field_office = $payload->field_office;
				$Y_M = $payload->Y_M;
				$fallbackOfficeId = (isset($payload->officeId) && $payload->officeId !== '') ? $payload->officeId : '';
				$curr_date = strtotime(date($Y_M."-01"));
				$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
				$result = $this->carryInsertRows;
				goto carry_insert_migrate_f21t1_v2;
			}

			$field_office = $payload->field_office;
			$Y_M = $payload->Y_M;
			$datenow = date("Y-m-d H:i:s");
			

			//F21 T1-T2 -> T1
			// echo "\n\nTransferring to F21 T1 Started....";

			$curr_date = strtotime(date($Y_M."-01"));
			#echo $curr_date;
			$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
			// echo "\nTransferring to date: ".$date_transfer."\n";

			$query = $this->db->query("SELECT * FROM F21T1 WHERE field_office = '".$this->carrySql($field_office)."' and Y_M = '".$this->carrySql($Y_M)."' and status = '1'");

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}



			$query = $this->db->query("SELECT *, petitioner_name as `petitioner`, received_date as `date_rcv`, investigating_officer_name as `investigating_officer`  FROM F21T2_RCV WHERE field_office = '".$this->carrySql($field_office)."' and Y_M = '".$this->carrySql($Y_M)."' and status = '1'");

			
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}


			#var_dump($array1);


			$query = $this->db->query("SELECT * FROM F21T2_ACTED WHERE field_office = '".$this->carrySql($field_office)."' and Y_M = '".$this->carrySql($Y_M)."' and status = '1'");

			$array2 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array2, $value);
					}
					
				}
			}
			#var_dump($array2);
			$result = $this->check_diff_multi($array1, $array2);
			#var_dump($result);
			if ($this->carryListOnly) {
				$this->carryListed = array_values($result);
				return;
			}
			carry_insert_migrate_f21t1_v2:
			foreach($result as $key => $value){
				$query_check = $this->db->query("SELECT docket_no FROM F21T1 WHERE field_office = '".$this->carrySql($field_office)."' and docket_no ='".$this->carrySql($value['docket_no'])."' and Y_M = '".$this->carrySql($date_transfer)."'");

				
				if($query_check){
					if($query_check->num_rows() > 0){
						// echo "\n".$value['docket_no']." ALREADY EXISTS...";
					}else{
						//INSERT
						// echo "\nINSERTING ".$value['docket_no']."...";
						$sql = "INSERT INTO F21T1 SET field_office = '".$this->carrySql($field_office)."', Y_M = '".$this->carrySql($date_transfer)."', docket_no='".$this->carrySql($value['docket_no'])."', petitioner = '".$this->carrySql($value['petitioner'])."', date_rcv = '".$this->carrySql($value['date_rcv'])."' , investigating_officer='".$this->carrySql($value['investigating_officer'])."', status=1,source=2,created_by=0";
						// echo $sql;
						$query_insert = $this->db->query($sql);


					}
				}
			}
			// echo "\n\nTransferring to F21 T1 Done....";

		}
		public function migrate_f21t3_v2($payload){
			if ($this->carryInsertOnly) {
				$field_office = $payload->field_office;
				$Y_M = $payload->Y_M;
				$fallbackOfficeId = (isset($payload->officeId) && $payload->officeId !== '') ? $payload->officeId : '';
				$curr_date = strtotime(date($Y_M."-01"));
				$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
				$result = $this->carryInsertRows;
				goto carry_insert_migrate_f21t3_v2;
			}

			$field_office = $payload->field_office;
			$Y_M = $payload->Y_M;
			$datenow = date("Y-m-d H:i:s");
			
			//F21 T3 & T4-> T3
			// echo "\n\nTransferring to F21 T3 Started....";

			$curr_date = strtotime(date($Y_M."-01"));
			#echo $curr_date;
			$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
			// echo "\nTransferring to date: ".$date_transfer."\n";

			$query = $this->db->query("SELECT * FROM F21T3 WHERE field_office = '".$this->carrySql($field_office)."' and Y_M = '".$this->carrySql($Y_M)."' and status = '1'");

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}

			$query = $this->db->query("SELECT * FROM F21T2_ACTED WHERE field_office = '".$this->carrySql($field_office)."' and Y_M = '".$this->carrySql($Y_M)."' and status = '1'");

			
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}



			$query = $this->db->query("SELECT * FROM F21T4 WHERE field_office = '".$this->carrySql($field_office)."' and Y_M = '".$this->carrySql($Y_M)."' and status = '1'");

			$array2 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array2, $value);
					}
					
				}
			}
			#var_dump($array2);
			$result = $this->check_diff_multi($array1, $array2);
			#var_dump($result);
			if ($this->carryListOnly) {
				$this->carryListed = array_values($result);
				return;
			}
			carry_insert_migrate_f21t3_v2:
			foreach($result as $key => $value){
				$query_check = $this->db->query("SELECT docket_no FROM F21T3 WHERE field_office = '".$this->carrySql($field_office)."' and docket_no ='".$this->carrySql($value['docket_no'])."' and status = '1' and Y_M = '".$this->carrySql($date_transfer)."'");

				
				if($query_check){
					if($query_check->num_rows() > 0){
						// echo "\n".$value['docket_no']." ALREADY EXISTS...";
					}else{
						//INSERT
						// echo "\nINSERTING ".$value['docket_no']."...";
						// $sql = "INSERT INTO F21T3 SET field_office = '".$this->carrySql($field_office)."', Y_M = '".$this->carrySql($date_transfer)."', docket_no='".$this->carrySql($value['docket_no'])."', petitioner = '".$this->carrySql($value['petitioner'])."', psir_rec = '".$this->carrySql($value['psir_rec'])."' ,psir_date = '".$this->carrySql($value['psir_date'])."' ,manifest = '".$this->carrySql($value['manifest'])."' , investigating_officer='".$this->carrySql($value['investigating_officer'])."', status=1,source=2,created_by=0";
						// echo $sql;
						$sql = "INSERT INTO F21T3 SET field_office = '".$this->carrySql($field_office)."', Y_M = '".$this->carrySql($date_transfer)."', docket_no='".$this->carrySql($value['docket_no'])."',psir_date = '".$this->carrySql($value['psir_date'])."'";

						if (isset($value['petitioner'])) {
						    $sql .= ", petitioner = '".$this->carrySql($value['petitioner'])."'";
						}

						if (isset($value['psir_rec'])) {
						    $sql .= ", psir_rec = '".$this->carrySql($value['psir_rec'])."'";
						}

						if (isset($value['manifest'])) {
						    $sql .= ", manifest = '".$this->carrySql($value['manifest'])."'";
						}

						if (isset($value['investigating_officer'])) {
						    $sql .= ", investigating_officer = '".$this->carrySql($value['investigating_officer'])."'";
						}

						$sql .= ", status = 1, source = 2, created_by = 0";
						// echo $sql;
						$query_insert = $this->db->query($sql);


					}
				}
			}
			// echo "\n\nTransferring to F21 T3 Done....";

		}
		public function migrate_f21t5_v2($payload){
			if ($this->carryInsertOnly) {
				$field_office = $payload->field_office;
				$Y_M = $payload->Y_M;
				$fallbackOfficeId = (isset($payload->officeId) && $payload->officeId !== '') ? $payload->officeId : '';
				$curr_date = strtotime(date($Y_M."-01"));
				$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
				$result = $this->carryInsertRows;
				goto carry_insert_migrate_f21t5_v2;
			}

			$field_office = $payload->field_office;
			$Y_M = $payload->Y_M;
			$datenow = date("Y-m-d H:i:s");
			
			// echo "\n\nTransferring to F21 T5 Started....";

			$curr_date = strtotime(date($Y_M."-01"));
			#echo $curr_date;
			$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
			// echo "\nTransferring to date: ".$date_transfer."\n";

			$query = $this->db->query("SELECT * FROM F21T5 WHERE field_office = '".$this->carrySql($field_office)."' and status = '1' and Y_M = '".$this->carrySql($Y_M)."'");

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}

			$query = $this->db->query("SELECT * FROM F21T6_RCV WHERE field_office = '".$this->carrySql($field_office)."' and status = '1' and Y_M = '".$this->carrySql($Y_M)."'");

			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}



			$query = $this->db->query("SELECT * FROM F21T6_CMPLTD WHERE field_office = '".$this->carrySql($field_office)."' and status = '1' and Y_M = '".$this->carrySql($Y_M)."'");

			$array2 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array2, $value);
					}
					
				}
			}
			#var_dump($array2);
			$result = $this->check_diff_multi($array1, $array2);
			#var_dump($result);
			if ($this->carryListOnly) {
				$this->carryListed = array_values($result);
				return;
			}
			carry_insert_migrate_f21t5_v2:
			foreach($result as $key => $value){
				$query_check = $this->db->query("SELECT docket_no FROM F21T5 WHERE field_office = '".$this->carrySql($field_office)."' and docket_no ='".$this->carrySql($value['docket_no'])."' and Y_M = '".$this->carrySql($date_transfer)."'");

				
				if($query_check){
					if($query_check->num_rows() > 0){
						// echo "\n".$value['docket_no']." ALREADY EXISTS...";
					}else{
						//INSERT
						// echo "\nINSERTING ".$value['docket_no']."...";
						$sql = "INSERT INTO F21T5 SET field_office = '".$this->carrySql($field_office)."', Y_M = '".$this->carrySql($date_transfer)."', docket_no='".$this->carrySql($value['docket_no'])."', petitioner = '".$this->carrySql($value['petitioner'])."', referring_office = '".$this->carrySql($value['referring_office'])."' ,received_date = '".$this->carrySql($value['received_date'])."' ,reasons = '".$this->carrySql($value['reasons'])."' , investigating_officer='".$this->carrySql($value['investigating_officer'])."', status=1,source=2,created_by=0";
						// echo $sql;
						$query_insert = $this->db->query($sql);
						// echo $query_insert;


					}
				}
			}
			// echo "\n\nTransferring to F21 T5 Done....";

		}
		public function migrate_f21t7_pardon_v2($payload){
			if ($this->carryInsertOnly) {
				$field_office = $payload->field_office;
				$Y_M = $payload->Y_M;
				$fallbackOfficeId = (isset($payload->officeId) && $payload->officeId !== '') ? $payload->officeId : '';
				$curr_date = strtotime(date($Y_M."-01"));
				$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
				$result = $this->carryInsertRows;
				goto carry_insert_migrate_f21t7_pardon_v2;
			}

			$field_office = $payload->field_office;
			$Y_M = $payload->Y_M;
			$datenow = date("Y-m-d H:i:s");	
			// echo "\n\nTransferring to F21 T7 Pardon Started....";

			$curr_date = strtotime(date($Y_M."-01"));
			#echo $curr_date;
			$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
			// echo "\nTransferring to date: ".$date_transfer."\n";

			$query = $this->db->query("SELECT * FROM F21T7_PARDON WHERE field_office = '".$this->carrySql($field_office)."' and status = '1' and Y_M = '".$this->carrySql($Y_M)."'");

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}

			$query = $this->db->query("SELECT * FROM F21T8_PARDON WHERE field_office = '".$this->carrySql($field_office)."' and status = '1' and Y_M = '".$this->carrySql($Y_M)."'");

			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}



			$query = $this->db->query("SELECT * FROM F21T11_PARDON WHERE field_office = '".$this->carrySql($field_office)."' and status = '1' and Y_M = '".$this->carrySql($Y_M)."'");

			$array2 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array2, $value);
					}
					
				}
			}

			$query = $this->db->query("SELECT * FROM F21T13_PARDON WHERE field_office = '".$this->carrySql($field_office)."' and status = '1' and Y_M = '".$this->carrySql($Y_M)."'");

			//$array2 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array2, $value);
					}
					
				}
			}


			#var_dump($array2);
			$result = $this->check_diff_multi($array1, $array2);
			// var_dump($result);
			if ($this->carryListOnly) {
				$this->carryListed = array_values($result);
				return;
			}
			carry_insert_migrate_f21t7_pardon_v2:
			foreach($result as $key => $value){
				$query_check = $this->db->query("SELECT docket_no FROM F21T7_PARDON WHERE field_office = '".$this->carrySql($field_office)."' and docket_no ='".$this->carrySql($value['docket_no'])."' and status = '1' and Y_M = '".$this->carrySql($date_transfer)."'");

				
				if($query_check){
					if($query_check->num_rows() > 0){
						// echo "\n".$value['docket_no']." ALREADY EXISTS...";
					}else{
						//INSERT
						// echo "\nINSERTING ".$value['docket_no']."...";
						$sql = "INSERT INTO F21T7_PARDON SET field_office = '".$this->carrySql($field_office)."', Y_M = '".$this->carrySql($date_transfer)."', docket_no='".$this->carrySql($value['docket_no'])."', probationer = '".$this->carrySql($value['probationer'])."', case_classification = '".$this->carrySql($value['case_classification'])."' ,received_date = '".$this->carrySql($value['received_date'])."' ,probation_start = '".$this->carrySql($value['probation_start'])."' , probation_end = '".$this->carrySql($value['probation_end'])."' , supervising_officer='".$this->carrySql($value['supervising_officer'])."', status=1,source=2,created_by=0";
						// echo $sql;
						$query_insert = $this->db->query($sql);


					}
				}
			}
			// echo "\n\nTransferring to F21 T7 PARDON Done....";
			
		}
		public function migrate_f21t7_parol_v2($payload){
			if ($this->carryInsertOnly) {
				$field_office = $payload->field_office;
				$Y_M = $payload->Y_M;
				$fallbackOfficeId = (isset($payload->officeId) && $payload->officeId !== '') ? $payload->officeId : '';
				$curr_date = strtotime(date($Y_M."-01"));
				$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
				$result = $this->carryInsertRows;
				goto carry_insert_migrate_f21t7_parol_v2;
			}

			$field_office = $payload->field_office;
			$Y_M = $payload->Y_M;
			$datenow = date("Y-m-d H:i:s");
			
			// echo "\n\nTransferring to F21 T7 PAROL Started....";

			$curr_date = strtotime(date($Y_M."-01"));
			#echo $curr_date;
			$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
			// echo "\nTransferring to date: ".$date_transfer."\n";

			$query = $this->db->query("SELECT * FROM F21T7_PAROL WHERE field_office = '".$this->carrySql($field_office)."' and status = '1' and Y_M = '".$this->carrySql($Y_M)."'");

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}

			$query = $this->db->query("SELECT * FROM F21T8_PAROL WHERE field_office = '".$this->carrySql($field_office)."' and status = '1' and Y_M = '".$this->carrySql($Y_M)."'");

			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}

			$query = $this->db->query("SELECT * FROM F21T11_PAROL WHERE field_office = '".$this->carrySql($field_office)."' and status = '1' and Y_M = '".$this->carrySql($Y_M)."'");

			$array2 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array2, $value);
					}
					
				}
			}
			$query = $this->db->query("SELECT * FROM F21T13_PAROL WHERE field_office = '".$this->carrySql($field_office)."' and status = '1' and Y_M = '".$this->carrySql($Y_M)."'");

			//$array2 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array2, $value);
					}
					
				}
			}

			#var_dump($array2);
			$result = $this->check_diff_multi($array1, $array2);
			#var_dump($result);
			if ($this->carryListOnly) {
				$this->carryListed = array_values($result);
				return;
			}
			carry_insert_migrate_f21t7_parol_v2:
			foreach($result as $key => $value){
				$query_check = $this->db->query("SELECT docket_no FROM F21T7_PAROL WHERE field_office = '".$this->carrySql($field_office)."' and docket_no ='".$this->carrySql($value['docket_no'])."' and Y_M = '".$this->carrySql($date_transfer)."'");

				
				if($query_check){
					if($query_check->num_rows() > 0){
						// echo "\n".$value['docket_no']." ALREADY EXISTS...";
					}else{
						//INSERT
						// echo "\nINSERTING ".$value['docket_no']."...";
						$sql = "INSERT INTO F21T7_PAROL SET field_office = '".$this->carrySql($field_office)."', Y_M = '".$this->carrySql($date_transfer)."', docket_no='".$this->carrySql($value['docket_no'])."', probationer = '".$this->carrySql($value['probationer'])."', case_classification = '".$this->carrySql($value['case_classification'])."' ,received_date = '".$this->carrySql($value['received_date'])."' ,probation_start = '".$this->carrySql($value['probation_start'])."' , probation_end = '".$this->carrySql($value['probation_end'])."' , supervising_officer='".$this->carrySql($value['supervising_officer'])."', status=1,source=2,created_by=0";
						// echo $sql;
						$query_insert = $this->db->query($sql);


					}
				}
			}
			// echo "\n\nTransferring to F21 T7 PAROL Done....";

		}
		public function migrate_f21t10_pardon_v2($payload){
			if ($this->carryInsertOnly) {
				$field_office = $payload->field_office;
				$Y_M = $payload->Y_M;
				$fallbackOfficeId = (isset($payload->officeId) && $payload->officeId !== '') ? $payload->officeId : '';
				$curr_date = strtotime(date($Y_M."-01"));
				$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
				$result = $this->carryInsertRows;
				goto carry_insert_migrate_f21t10_pardon_v2;
			}

			$field_office = $payload->field_office;
			$Y_M = $payload->Y_M;
			$datenow = date("Y-m-d H:i:s");
			
			// echo "\n\nTransferring to F21 T10 PARDON Started....";

			$curr_date = strtotime(date($Y_M."-01"));
			#echo $curr_date;
			$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
			// echo "\nTransferring to date: ".$date_transfer."\n";

			$query = $this->db->query("SELECT * FROM F21T10_PARDON WHERE field_office = '".$this->carrySql($field_office)."' and status = '1' and Y_M = '".$this->carrySql($Y_M)."'");

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}

			
			$query = $this->db->query("SELECT *, disposed_decision as `submitted_decision`,disposed_date as `submitted_date` FROM F21T9_PARDON WHERE field_office = '".$this->carrySql($field_office)."' and status = '1' and Y_M = '".$this->carrySql($Y_M)."'");
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
				}
			}


			$query = $this->db->query("SELECT * FROM F21T11_PARDON WHERE field_office = '".$this->carrySql($field_office)."' and status = '1' and Y_M = '".$this->carrySql($Y_M)."'");

			$array2 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array2, $value);
					}
					
				}
			}
			#var_dump($array2);
			$result = $this->check_diff_multi($array1, $array2);
			#var_dump($result);
			if ($this->carryListOnly) {
				$this->carryListed = array_values($result);
				return;
			}
			carry_insert_migrate_f21t10_pardon_v2:
			foreach($result as $key => $value){
				$query_check = $this->db->query("SELECT docket_no FROM F21T10_PARDON WHERE field_office = '".$this->carrySql($field_office)."' and docket_no ='".$this->carrySql($value['docket_no'])."' and Y_M = '".$this->carrySql($date_transfer)."'");

				
				if($query_check){
					if($query_check->num_rows() > 0){
						// echo "\n".$value['docket_no']." ALREADY EXISTS...";
					}else{
						//INSERT
						// echo "\nINSERTING ".$value['docket_no']."...";
						$sql = "INSERT INTO F21T10_PARDON SET field_office = '".$this->carrySql($field_office)."', Y_M = '".$this->carrySql($date_transfer)."', docket_no='".$this->carrySql($value['docket_no'])."', probationer = '".$this->carrySql($value['probationer'])."', submitted_decision = '".$this->carrySql($value['submitted_decision'])."' ,submitted_date = '".$this->carrySql($value['submitted_date'])."' , supervising_officer='".$this->carrySql($value['supervising_officer'])."', status=1,source=2,created_by=0";
						// echo $sql;
						$query_insert = $this->db->query($sql);


					}
				}
			}
			// echo "\n\nTransferring to F21 T10 PARDON Done....";

		}
		public function migrate_f21t10_parol_v2($payload){
			if ($this->carryInsertOnly) {
				$field_office = $payload->field_office;
				$Y_M = $payload->Y_M;
				$fallbackOfficeId = (isset($payload->officeId) && $payload->officeId !== '') ? $payload->officeId : '';
				$curr_date = strtotime(date($Y_M."-01"));
				$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
				$result = $this->carryInsertRows;
				goto carry_insert_migrate_f21t10_parol_v2;
			}

			$field_office = $payload->field_office;
			$Y_M = $payload->Y_M;
			$datenow = date("Y-m-d H:i:s");
			// echo "\n\nTransferring to F21 T10 PAROL Started....";

			$curr_date = strtotime(date($Y_M."-01"));
			#echo $curr_date;
			$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
			// echo "\nTransferring to date: ".$date_transfer."\n";

			$query = $this->db->query("SELECT * FROM F21T10_PAROL WHERE field_office = '".$this->carrySql($field_office)."' and status = '1' and Y_M = '".$this->carrySql($Y_M)."'");

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}

			$query = $this->db->query("SELECT *, disposed_decision as `submitted_decision`,disposed_date as `submitted_date` FROM F21T9_PAROL WHERE field_office = '".$this->carrySql($field_office)."' and status = '1' and Y_M = '".$this->carrySql($Y_M)."'");
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
				}
			}

			$query = $this->db->query("SELECT * FROM F21T11_PAROL WHERE field_office = '".$this->carrySql($field_office)."' and status = '1' and Y_M = '".$this->carrySql($Y_M)."'");

			$array2 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array2, $value);
					}
					
				}
			}
			#var_dump($array2);
			$result = $this->check_diff_multi($array1, $array2);
			#var_dump($result);
			if ($this->carryListOnly) {
				$this->carryListed = array_values($result);
				return;
			}
			carry_insert_migrate_f21t10_parol_v2:
			foreach($result as $key => $value){
				$query_check = $this->db->query("SELECT docket_no FROM F21T10_PAROL WHERE field_office = '".$this->carrySql($field_office)."' and docket_no ='".$this->carrySql($value['docket_no'])."' and Y_M = '".$this->carrySql($date_transfer)."'");

				
				if($query_check){
					if($query_check->num_rows() > 0){
						// echo "\n".$value['docket_no']." ALREADY EXISTS...";
					}else{
						//INSERT
						// echo "\nINSERTING ".$value['docket_no']."...";
						$sql = "INSERT INTO F21T10_PAROL SET field_office = '".$this->carrySql($field_office)."', Y_M = '".$this->carrySql($date_transfer)."', docket_no='".$this->carrySql($value['docket_no'])."', probationer = '".$this->carrySql($value['probationer'])."', submitted_decision = '".$this->carrySql($value['submitted_decision'])."' ,submitted_date = '".$this->carrySql($value['submitted_date'])."' , supervising_officer='".$this->carrySql($value['supervising_officer'])."', status=1,source=2,created_by=0";
						// echo $sql;
						$query_insert = $this->db->query($sql);


					}
				}
			}
			// echo "\n\nTransferring to F21 T10 PAROL Done....";

			
		}
		public function migrate_f21t12_pardon_v2($payload){
			if ($this->carryInsertOnly) {
				$field_office = $payload->field_office;
				$Y_M = $payload->Y_M;
				$fallbackOfficeId = (isset($payload->officeId) && $payload->officeId !== '') ? $payload->officeId : '';
				$curr_date = strtotime(date($Y_M."-01"));
				$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
				$result = $this->carryInsertRows;
				goto carry_insert_migrate_f21t12_pardon_v2;
			}

			$field_office = $payload->field_office;
			$Y_M = $payload->Y_M;
			$datenow = date("Y-m-d H:i:s");
			
			// echo "\n\nTransferring to F21 T12 PARDON Started....";

			$curr_date = strtotime(date($Y_M."-01"));
			#echo $curr_date;
			$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
			// echo "\nTransferring to date: ".$date_transfer."\n";

			$query = $this->db->query("SELECT * FROM F21T12_PARDON WHERE field_office = '".$this->carrySql($field_office)."' and status = '1' and Y_M = '".$this->carrySql($Y_M)."'");

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}


			$query = $this->db->query("SELECT * FROM F21T13_PARDON WHERE field_office = '".$this->carrySql($field_office)."' and status = '1' and Y_M = '".$this->carrySql($Y_M)."'");

			$array2 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array2, $value);
					}
					
				}
			}
			#var_dump($array2);
			$result = $this->check_diff_multi($array1, $array2);
			#var_dump($result);
			if ($this->carryListOnly) {
				$this->carryListed = array_values($result);
				return;
			}
			carry_insert_migrate_f21t12_pardon_v2:
			foreach($result as $key => $value){
				$query_check = $this->db->query("SELECT docket_no FROM F21T12_PARDON WHERE field_office = '".$this->carrySql($field_office)."' and docket_no ='".$this->carrySql($value['docket_no'])."' and Y_M = '".$this->carrySql($date_transfer)."'");

				
				if($query_check){
					if($query_check->num_rows() > 0){
						// echo "\n".$value['docket_no']." ALREADY EXISTS...";
					}else{
						//INSERT
						// echo "\nINSERTING ".$value['docket_no']."...";
						$sql = "INSERT INTO F21T12_PARDON SET field_office = '".$this->carrySql($field_office)."', Y_M = '".$this->carrySql($date_transfer)."', docket_no='".$this->carrySql($value['docket_no'])."', probationer = '".$this->carrySql($value['probationer'])."', submitted_decision = '".$this->carrySql($value['submitted_decision'])."' ,submitted_date = '".$this->carrySql($value['submitted_date'])."' , supervising_officer='".$this->carrySql($value['supervising_officer'])."', status=1,source=2,created_by=0";
						// echo $sql;
						$query_insert = $this->db->query($sql);


					}
				}
			}
			// echo "\n\nTransferring to F21 T12 PARDON Done....";

		}
		public function migrate_f21t12_parol_v2($payload){
			if ($this->carryInsertOnly) {
				$field_office = $payload->field_office;
				$Y_M = $payload->Y_M;
				$fallbackOfficeId = (isset($payload->officeId) && $payload->officeId !== '') ? $payload->officeId : '';
				$curr_date = strtotime(date($Y_M."-01"));
				$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
				$result = $this->carryInsertRows;
				goto carry_insert_migrate_f21t12_parol_v2;
			}

			$field_office = $payload->field_office;
			$Y_M = $payload->Y_M;
			$datenow = date("Y-m-d H:i:s");
			
			// echo "\n\nTransferring to F21 T12 PAROL Started....";

			$curr_date = strtotime(date($Y_M."-01"));
			#echo $curr_date;
			$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
			// echo "\nTransferring to date: ".$date_transfer."\n";

			$query = $this->db->query("SELECT * FROM F21T12_PAROL WHERE field_office = '".$this->carrySql($field_office)."' and status = '1' and Y_M = '".$this->carrySql($Y_M)."'");

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}


			$query = $this->db->query("SELECT * FROM F21T13_PAROL WHERE field_office = '".$this->carrySql($field_office)."' and status = '1' and Y_M = '".$this->carrySql($Y_M)."'");

			$array2 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array2, $value);
					}
					
				}
			}
			#var_dump($array2);
			$result = $this->check_diff_multi($array1, $array2);
			#var_dump($result);
			if ($this->carryListOnly) {
				$this->carryListed = array_values($result);
				return;
			}
			carry_insert_migrate_f21t12_parol_v2:
			foreach($result as $key => $value){
				$query_check = $this->db->query("SELECT docket_no FROM F21T12_PAROL WHERE field_office = '".$this->carrySql($field_office)."' and docket_no ='".$this->carrySql($value['docket_no'])."' and Y_M = '".$this->carrySql($date_transfer)."'");

				
				if($query_check){
					if($query_check->num_rows() > 0){
						// echo "\n".$value['docket_no']." ALREADY EXISTS...";
					}else{
						//INSERT
						// echo "\nINSERTING ".$value['docket_no']."...";
						$sql = "INSERT INTO F21T12_PAROL SET field_office = '".$this->carrySql($field_office)."', Y_M = '".$this->carrySql($date_transfer)."', docket_no='".$this->carrySql($value['docket_no'])."', probationer = '".$this->carrySql($value['probationer'])."', submitted_decision = '".$this->carrySql($value['submitted_decision'])."' ,submitted_date = '".$this->carrySql($value['submitted_date'])."' , supervising_officer='".$this->carrySql($value['supervising_officer'])."', status=1,source=2,created_by=0";
						// echo $sql;
						$query_insert = $this->db->query($sql);

					}
				}
			}
			// echo "\n\nTransferring to F21 T12 PAROL Done....";

		}
		public function migrate_f21t14_pardon_v2($payload){
			if ($this->carryInsertOnly) {
				$field_office = $payload->field_office;
				$Y_M = $payload->Y_M;
				$fallbackOfficeId = (isset($payload->officeId) && $payload->officeId !== '') ? $payload->officeId : '';
				$curr_date = strtotime(date($Y_M."-01"));
				$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
				$result = $this->carryInsertRows;
				goto carry_insert_migrate_f21t14_pardon_v2;
			}

			$field_office = $payload->field_office;
			$Y_M = $payload->Y_M;
			$datenow = date("Y-m-d H:i:s");
			
			// echo "\n\nTransferring to F21 T14 PARDON Started....";

			$curr_date = strtotime(date($Y_M."-01"));
			#echo $curr_date;
			$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
			// echo "\nTransferring to date: ".$date_transfer."\n";

			$query = $this->db->query("SELECT * FROM F21T14_PARDON WHERE field_office = '".$this->carrySql($field_office)."' and status = '1' and Y_M = '".$this->carrySql($Y_M)."'");

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}

			$query = $this->db->query("SELECT * FROM F21T15_RCV_PARDON WHERE field_office = '".$this->carrySql($field_office)."' and status = '1' and Y_M = '".$this->carrySql($Y_M)."'");

			#$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}


			$query = $this->db->query("SELECT * FROM F21T15_TERM_PARDON WHERE field_office = '".$this->carrySql($field_office)."' and status = '1' and Y_M = '".$this->carrySql($Y_M)."'");

			$array2 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array2, $value);
					}
					
				}
			}
			#var_dump($array2);
			$result = $this->check_diff_multi($array1, $array2);
			#var_dump($result);
			if ($this->carryListOnly) {
				$this->carryListed = array_values($result);
				return;
			}
			carry_insert_migrate_f21t14_pardon_v2:
			foreach($result as $key => $value){
				$query_check = $this->db->query("SELECT docket_no FROM F21T14_PARDON WHERE field_office = '".$this->carrySql($field_office)."' and docket_no ='".$this->carrySql($value['docket_no'])."' and Y_M = '".$this->carrySql($date_transfer)."'");

				
				if($query_check){
					if($query_check->num_rows() > 0){
						// echo "\n".$value['docket_no']." ALREADY EXISTS...";
					}else{
						//INSERT
						// echo "\nINSERTING ".$value['docket_no']."...";
						$sql = "INSERT INTO F21T14_PARDON SET field_office = '".$this->carrySql($field_office)."', Y_M = '".$this->carrySql($date_transfer)."', docket_no='".$this->carrySql($value['docket_no'])."', probationer = '".$this->carrySql($value['probationer'])."', referral_office = '".$this->carrySql($value['referral_office'])."' ,received_date = '".$this->carrySql($value['received_date'])."' , case_classification = '".$this->carrySql($value['case_classification'])."' , supervising_officer='".$this->carrySql($value['supervising_officer'])."', status=1,source=2,created_by=0";
						// echo $sql;
						$query_insert = $this->db->query($sql);


					}
				}
			}
			// echo "\n\nTransferring to F21 T14 PARDON Done....";

		}
		public function migrate_f21t14_parol_v2($payload){
			if ($this->carryInsertOnly) {
				$field_office = $payload->field_office;
				$Y_M = $payload->Y_M;
				$fallbackOfficeId = (isset($payload->officeId) && $payload->officeId !== '') ? $payload->officeId : '';
				$curr_date = strtotime(date($Y_M."-01"));
				$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
				$result = $this->carryInsertRows;
				goto carry_insert_migrate_f21t14_parol_v2;
			}

			$field_office = $payload->field_office;
			$Y_M = $payload->Y_M;
			$datenow = date("Y-m-d H:i:s");
			
			// echo "\n\nTransferring to F21 T14 PAROL Started....";

			$curr_date = strtotime(date($Y_M."-01"));
			#echo $curr_date;
			$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
			// echo "\nTransferring to date: ".$date_transfer."\n";

			$sql = "SELECT * FROM F21T14_PAROL WHERE field_office = '".$this->carrySql($field_office)."' and status = '1' and Y_M = '".$this->carrySql($Y_M)."'";
			#echo "\n".$sql;
			$query = $this->db->query($sql);

			$array1 = array();
			if($query){
				#echo $query->num_rows();
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}

			$sql = "SELECT * FROM F21T15_RCV_PAROL WHERE field_office = '".$this->carrySql($field_office)."' and status = '1' and Y_M = '".$this->carrySql($Y_M)."'";
			#echo "\n".$sql;
			$query = $this->db->query($sql);

			#$array1 = array();
			if($query){
				#echo $query->num_rows();
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}

			$sql = "SELECT * FROM F21T15_TERM_PAROL WHERE field_office = '".$this->carrySql($field_office)."' and  status = '1' and Y_M = '".$this->carrySql($Y_M)."'";
			#echo "\n".$sql;
			$query = $this->db->query($sql);

			$array2 = array();
			if($query){
				#echo $query->num_rows();
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array2, $value);
					}
					
				}
			}
			#var_dump($array2);
			$result = $this->check_diff_multi($array1, $array2);
			#var_dump($result);
			if ($this->carryListOnly) {
				$this->carryListed = array_values($result);
				return;
			}
			carry_insert_migrate_f21t14_parol_v2:
			foreach($result as $key => $value){
				$sql = "SELECT docket_no FROM F21T14_PAROL WHERE field_office = '".$this->carrySql($field_office)."' and docket_no ='".$this->carrySql($value['docket_no'])."' and Y_M = '".$this->carrySql($date_transfer)."'";
				#echo "\n".$sql;
				$query_check = $this->db->query($sql);

				
				if($query_check){
					#echo $query_check->num_rows();

					if($query_check->num_rows() > 0){
						// echo "\n".$value['docket_no']." ALREADY EXISTS...";
					}else{
						//INSERT
						// echo "\nINSERTING ".$value['docket_no']."...";
						// $sql = "INSERT INTO F21T14_PAROL SET field_office = '".$this->carrySql($field_office)."', Y_M = '".$this->carrySql($date_transfer)."', docket_no='".$this->carrySql($value['docket_no'])."', probationer = '".$this->carrySql($value['probationer'])."', referral_office = '".$this->carrySql($value['referral_office'])."' ,received_date = '".$this->carrySql($value['received_date'])."' , case_classification = '".$this->carrySql($value['case_classification'])."' , supervising_officer='".$this->carrySql($value['supervising_officer'])."', ". (isset($value['reasons']) ? "reasons='".$value['reasons']."" : "")."', status=1,source=2,created_by=0";

						$sql = "INSERT INTO F21T14_PAROL SET field_office = '".$this->carrySql($field_office)."', Y_M = '".$this->carrySql($date_transfer)."', docket_no='".$this->carrySql($value['docket_no'])."', probationer = '".$this->carrySql($value['probationer'])."', referral_office = '".$this->carrySql($value['referral_office'])."' ,received_date = '".$this->carrySql($value['received_date'])."' , case_classification = '".$this->carrySql($value['case_classification'])."' , supervising_officer='".$this->carrySql($value['supervising_officer'])."'";

						if (isset($value['reasons'])) {
						    $sql .= ", reasons = '".$this->carrySql($value['reasons'])."'";
						}

						$sql .= ", status = 1, source = 2, created_by = 0";
						// echo $sql;
						$query_insert = $this->db->query($sql);
						// echo $query_insert;
						// var_dump($query_insert);


					}
				}
			}
			// echo "\n\nTransferring to F21 T14 PAROL Done....";

		}



		public function migrate_f21t1($payload){
			return $this->runManualChunk('F21', 0, $payload);
		}
		public function migrate_f21t3($payload){
			return $this->runManualChunk('F21', 1, $payload);
		}
		public function migrate_f21t5($payload){
			return $this->runManualChunk('F21', 2, $payload);
		}
		public function migrate_f21t7_pardon($payload){
			return $this->runManualChunk('F21', 3, $payload);
		}
		public function migrate_f21t7_parol($payload){
			return $this->runManualChunk('F21', 4, $payload);
		}
		public function migrate_f21t10_pardon($payload){
			return $this->runManualChunk('F21', 5, $payload);
		}
		public function migrate_f21t10_parol($payload){
			return $this->runManualChunk('F21', 6, $payload);
		}
		public function migrate_f21t12_pardon($payload){
			return $this->runManualChunk('F21', 7, $payload);
		}
		public function migrate_f21t12_parol($payload){
			return $this->runManualChunk('F21', 8, $payload);
		}
		public function migrate_f21t14_pardon($payload){
			return $this->runManualChunk('F21', 9, $payload);
		}
		public function migrate_f21t14_parol($payload){
			return $this->runManualChunk('F21', 10, $payload);
		}
		public function migrate_offline($payload){
			if (!is_object($payload)) {
				$payload = new stdClass();
			}
			$form = (isset($payload->form) && $payload->form === 'F21') ? 'F21' : 'F5';
			return $this->runCarryOver($form, $payload);
		}

		public function migrate_offline_checker()
		{

			$field_office = $_GET['field'];
			$Y_M = $_GET['date'];
			$datenow = date("Y-m-d H:i:s");

			$curr_date = strtotime(date($Y_M."-01"));
			#echo $curr_date;
			$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
			echo "\nTransferring to date: ".$date_transfer."\n";
			
			echo "\n\nTransferring to F5 T7 Started....";

			$query = $this->db->query("SELECT * FROM F5T7 WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1");

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
				}
			}

			$query = $this->db->query("SELECT * FROM F5T8 WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1");

			
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}

			#var_dump($array1);

			$query = $this->db->query("SELECT * FROM F5T11 WHERE field_office = '".$field_office."' and disposed_decision != 'Extension of Probation Period' and Y_M = '".$Y_M."' AND status = 1");

			$array2 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array2, $value);
					}
					
				}
			}
			#var_dump($array2);
			$result = $this->check_diff_multi($array1, $array2);
			
			#var_dump($result);
			foreach($result as $key => $value){
				$this->db->reconnect();
				$query_check = $this->db->query("SELECT docket_no FROM F5T7 WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."' AND status = 1");

				
				if($query_check){
					if($query_check->num_rows() > 0){
						echo "\n".$value['docket_no']." ALREADY EXISTS...";
					}else{
						//INSERT
						echo "\nINSERTING ".$value['docket_no']."...";
						$this->db->reconnect();
						$sql = "INSERT INTO F5T7 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', probationer = '".$value['probationer']."',case_classification='".$value['case_classification']."', received_date = '".$value['received_date'] ."' , supervising_officer='".$value['supervising_officer']."', probation_start='".$value['probation_start']."', probation_end='".$value['probation_end']."', status=1,source=2,created_by=0";
						// echo $sql;
						$query_insert = $this->db->query($sql);
						$this->releaseDb();


					}
				}
			}
			echo "\n\nTransferring to F5 T7 Done....";
		}

		public function check_diff_multi($array1, $array2){
					    $exclude = array();
					    foreach($array2 as $val){
					    	$docket = strtoupper(preg_replace('/\s+/', '', $val['docket_no']));
					    	$exclude[$docket] = true;
					    }
					    foreach($array1 as $key2=>$val2){
					    	$docket = strtoupper(preg_replace('/\s+/', '', $val2['docket_no']));
					    	if(isset($exclude[$docket])){
					    		unset($array1[$key2]);
					    	}
					    }
					    return $array1;
					}

		protected function prepareManualCarryOver(){
			@set_time_limit(25);
			@ini_set('max_execution_time', '25');
			@ini_set('zlib.output_compression', '0');
			if (function_exists('apache_setenv')) {
				@apache_setenv('no-gzip', '1');
			}
			while (ob_get_level() > 0) {
				@ob_end_flush();
			}
			@ob_implicit_flush(true);
			$field = isset($_GET['field']) ? trim((string) $_GET['field']) : '';
			$ym = isset($_GET['date']) ? trim((string) $_GET['date']) : '';
			if ($field === '' || !preg_match('/^(19|20)\d{2}-(0[1-9]|1[0-2])$/', $ym)) {
				$this->failManualCarryOver('The carry over request is missing the field office or month.');
				return false;
			}
			$officeId = isset($_GET['officeId']) ? preg_replace('/[^A-Za-z0-9_-]/', '', (string) $_GET['officeId']) : '';
			$this->manualOfficeId = ($officeId === 'ALL') ? '' : $officeId;
			$this->manualPpisMisses = 0;
			if (!headers_sent()) {
				header('Content-Type: text/plain; charset=utf-8');
				header('X-Accel-Buffering: no');
				header('Cache-Control: no-cache');
			}
			echo str_repeat(' ', 2048)."\n";
			@flush();
			return true;
		}

		protected function openManualSection($label, $rows, $table, $tables){
			$this->manualLabel = $label;
			$this->manualDone = 0;
			$this->manualTotal = is_array($rows) ? count($rows) : 0;
			$this->manualTable = (int) $table;
			$this->manualTables = (int) $tables;
			if ($this->manualTotal === 0) {
				$this->reportManualCarryOver($label, 0, 0, $table, $tables);
			}
		}

		protected function reportManualCarryOver($label, $done, $total, $table, $tables){
			echo "\n@@PROGRESS@@ ".json_encode(array(
				'label' => $label,
				'done' => (int) $done,
				'total' => (int) $total,
				'table' => (int) $table,
				'tables' => (int) $tables,
			))."\n";
			@flush();
		}

		protected function finishManualCarryOver($message){
			if ($this->manualPpisMisses === 1) {
				$message .= ' 1 docket was not created in PPIS.';
			} elseif ($this->manualPpisMisses > 1) {
				$message .= ' '.$this->manualPpisMisses.' dockets were not created in PPIS.';
			}
			echo "\n@@DONE@@ ".json_encode(array('message' => $message))."\n";
			@flush();
		}

		protected function manualPpisOfficeId(&$value){
			$officeId = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $this->resolveF5T1OfficeId($value, $this->manualOfficeId));
			if ($officeId === 'ALL') {
				$officeId = '';
			}
			if ($officeId !== '') {
				$value['field_office_id'] = $officeId;
			}
			return $officeId;
		}

		protected function noteManualPpis($accepted){
			if (!$accepted) {
				$this->manualPpisMisses++;
			}
		}

		protected function failManualCarryOver($message){
			echo "\n@@FAILED@@ ".json_encode(array('message' => $message))."\n";
			@flush();
		}

		public function migrate_cron_per_region(){

			$payload = (object)array("REGION"=>$_GET['REGION']);
			$fieldOffice = json_decode($this->Pis_model->fetchFieldOfficeByRegion($payload));
			$datenow = date("Y-m-d H:i:s");
			echo $datenow;
			if($fieldOffice->status == "SUCCESS"){
				foreach($fieldOffice->payload as $keyFO => $valFO){
					$field_office = $valFO->NAME;
					$Y_M = $_GET['date'];
					echo "\nTransferring to F5 T1 Started....";
					echo $datenow;
					echo "------";
					$fallbackOfficeId = isset($valFO->ID) ? $valFO->ID : '';
					$query = $this->db->query("SELECT docket_no,petitioner_name as `petitioner`,received_date as `date_rcv`,investigating_officer_name as `investigating_officer`,field_office,field_office_id FROM F5T2_RCV WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1");
					$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}
					$this->db->reconnect();
					$query = $this->db->query("SELECT docket_no,petitioner,date_rcv,investigating_officer,field_office,field_office_id FROM F5T1 WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1");

					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}

					$this->db->reconnect();
					//F5 T2 (INSERT TO T1)
					$query = $this->db->query("SELECT docket_no,petitioner_name as `petitioner` FROM F5T2_ACTED WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1");

					$array2 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array2, $value);
							}
							
						}
					}
					$this->db->reconnect();
					$query = $this->db->query("SELECT docket_no,petitioner_name as `petitioner` FROM F5T2_NOTACTED WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1");

					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array2, $value);
							}
							
						}
					}

					$result = $this->check_diff_multi($array1, $array2);

					$curr_date = strtotime(date($Y_M."-01"));
					#echo $curr_date;
					$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
					echo "\nTransferring to date: ".$date_transfer."\n";

					foreach($result as $key => $value){
						$officeId = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $this->resolveF5T1OfficeId($value, $fallbackOfficeId));
						if ($officeId !== '') {
							$value['field_office_id'] = $officeId;
						}
						$this->db->reconnect();
						$query_check = $this->db->query("SELECT docket_no FROM F5T1 WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."' AND status = 1");

						
						if($query_check){
							if($query_check->num_rows() > 0){
								echo "\n".$value['docket_no']." ALREADY EXISTS...";
								$this->pushF5T1CarryOverToPpis($value, $officeId);
							}else{
								echo "\nINSERTING ".$value['docket_no']."...";
								$this->db->reconnect();
								// $sql = "INSERT INTO F5T1 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', petitioner = '".$value['petitioner']."',docket_no='".$value['docket_no']."', date_rcv = '".$value['date_rcv'] ."' , investigating_officer='".$value['investigating_officer']."', status=1,source=2,created_by=0";
								// #echo $sql;
								// $query_insert = $this->db->query($sql);
								
								$sql = "INSERT INTO F5T1 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', date_rcv = '".$value['date_rcv']."'";

								$optionalFields = [
								    'petitioner',
								    'investigating_officer',
								    'field_office_id'
								];

								foreach ($optionalFields as $field) {
								    if (isset($value[$field]) && $value[$field] !== '') {
								        $sql .= ", $field = '".$value[$field]."'";
								    }
								}

								$sql .= ", status = 1, source = 2, created_by = 0";
								$query_insert = $this->db->query($sql);
								$this->releaseDb();
								if ($query_insert) {
									$this->pushF5T1CarryOverToPpis($value, $officeId);
								}


							}
						}
					}
					echo "\n\nTransferring to F5 T1 Done....";


					//F5 T2 ACTED to T3
					echo "\n\nTransferring from F5 T2 Acted to F5 T3 Started....";

					$query = $this->db->query("SELECT * FROM F5T2_ACTED WHERE field_office = '".$field_office."' and transfer_date is NULL and Y_M = '".$Y_M."' AND status = 1");

					$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}
					foreach($array1 as $key => $value){
						
						$this->db->reconnect();
						$query_check = $this->db->query("SELECT docket_no FROM F5T3 WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."' AND status = 1");

						
						if($query_check){
							if($query_check->num_rows() > 0){
								echo "\n".$value['docket_no']." ALREADY EXISTS...";
							}else{

								$this->db->reconnect();
								$query_check2 = $this->db->query("SELECT docket_no FROM F5T4 WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$Y_M."' AND status = 1");

								if($query_check2){
									if($query_check2->num_rows() > 0){
										echo "\n".$value['docket_no']." ALREADY EXISTS...";
									}else{

										//INSERT
										$datenow = date("Y-m-d H:i:s");
										echo "\nINSERTING ".$value['docket_no']."...";
										$this->db->reconnect();
										$sql = "INSERT INTO F5T3 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', petitioner = '".$value['petitioner_name']."',docket_no='".$value['docket_no']."', psir_rec = '".$value['ppo_recommendation'] ."' ,psir_date = '".$value['psir_date'] ."' ,manifest = '".$value['manifest_date'] ."' , investigating_officer=NULL, status=1,source=2,created_by=0,created_date='".$datenow."'";
										$query_insert = $this->db->query($sql);
								$this->releaseDb();

									}
								}

							}
						}
					}


					//F5 T4 & T3
					echo "\n\nTransferring to F5 T3 Started....";

					$query = $this->db->query("SELECT * FROM F5T3 WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1");

					$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}

					$this->db->reconnect();
					$array2 = array();
					$query = $this->db->query("SELECT * FROM F5T4 WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1");

					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array2, $value);
							}
							
						}
					}
					$result = $this->check_diff_multi($array1, $array2);
					foreach($result as $key => $value){
						$this->db->reconnect();
						$query_check = $this->db->query("SELECT docket_no FROM F5T3 WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."' AND status = 1");

						
						if($query_check){
							if($query_check->num_rows() > 0){
								echo "\n".$value['docket_no']." ALREADY EXISTS...";
							}else{
								//INSERT
								echo "\nINSERTING ".$value['docket_no']."...";
								$this->db->reconnect();
								$sql = "INSERT INTO F5T3 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', petitioner = '".$value['petitioner']."',docket_no='".$value['docket_no']."', psir_rec = '".$value['psir_rec'] ."' ,psir_date = '".$value['psir_date'] ."' ,manifest = '".$value['manifest'] ."' , investigating_officer='".$value['investigating_officer']."', status=1,source=2,created_by=0";
								$query_insert = $this->db->query($sql);
								$this->releaseDb();


							}
						}
					}
					echo "\n\nTransferring to F5 T3 Done....";
					//

					//F5 T5 & T6
					echo "\n\nTransferring to F5 T5 Started....";

					$query = $this->db->query("SELECT docket_no,petitioner,received_date ,investigating_officer,field_office,field_office_id,referring_office,reasons FROM F5T5 WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1");

					$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}


					$query = $this->db->query("SELECT docket_no,petitioner,received_date ,investigating_officer,field_office,field_office_id,referring_office,reasons FROM F5T6_RCV WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1");

					
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}

					#var_dump($array1);

					$query = $this->db->query("SELECT docket_no,petitioner FROM F5T6_CMPLTD WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1");

					$array2 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array2, $value);
							}
							
						}
					}
					#var_dump($array2);
					$result = $this->check_diff_multi($array1, $array2);
					#var_dump($result);


					foreach($result as $key => $value){
						$officeId = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $this->resolveF5T1OfficeId($value, $fallbackOfficeId));
						if ($officeId !== '') {
							$value['field_office_id'] = $officeId;
						}
						$this->db->reconnect();
						$query_check = $this->db->query("SELECT docket_no FROM F5T5 WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."' AND status = 1");

						
						if($query_check){
							if($query_check->num_rows() > 0){
								echo "\n".$value['docket_no']." ALREADY EXISTS...";
								$this->pushF5T5CarryOverToPpis($value, $officeId);
							}else{
								echo "\nINSERTING ".$value['docket_no']."...";
								$this->db->reconnect();
								$sql = "INSERT INTO F5T5 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', received_date = '".$value['received_date']."'";

								if (isset($value['petitioner'])) {
								    $sql .= ", petitioner = '".$value['petitioner']."'";
								}

								if (isset($value['investigating_officer'])) {
								    $sql .= ", investigating_officer='".$value['investigating_officer']."'";
								}

								if (isset($value['reasons'])) {
								    $sql .= ", reasons='".$value['reasons']."'";
								}

								if (isset($value['field_office_id']) && $value['field_office_id'] !== '') {
								    $sql .= ", field_office_id='".$value['field_office_id']."'";
								}

								$sql .= ", referring_office='".$value['referring_office']."', status=1, source=2, created_by=0";

								$query_insert = $this->db->query($sql);
								$this->releaseDb();
								if ($query_insert) {
									$this->pushF5T5CarryOverToPpis($value, $officeId);
								}


							}
						}
					}
					echo "\n\nTransferring to F5 T5 Done....";


					//F5T7(FEB) = F5T7(JAN) + F5T8(JAN) - F5T11 (JAN)
					echo "\n\nTransferring to F5 T7 Started....";

					$query = $this->db->query("SELECT * FROM F5T7 WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1");

					$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
						}
					}

					$query = $this->db->query("SELECT * FROM F5T8 WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1");

					
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}

					#var_dump($array1);

					$query = $this->db->query("SELECT * FROM F5T11 WHERE field_office = '".$field_office."' and disposed_decision != 'Extension of Probation Period' and Y_M = '".$Y_M."' AND status = 1");

					$array2 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array2, $value);
							}
							
						}
					}
					#var_dump($array2);
					$result = $this->check_diff_multi($array1, $array2);
					#var_dump($result);
					foreach($result as $key => $value){
						$this->db->reconnect();
						$query_check = $this->db->query("SELECT docket_no FROM F5T7 WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."' AND status = 1");

						
						if($query_check){
							if($query_check->num_rows() > 0){
								echo "\n".$value['docket_no']." ALREADY EXISTS...";
							}else{
								//INSERT
								echo "\nINSERTING ".$value['docket_no']."...";
								$this->db->reconnect();
								$sql = "INSERT INTO F5T7 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', probationer = '".$value['probationer']."',case_classification='".$value['case_classification']."', received_date = '".$value['received_date'] ."' , supervising_officer='".$value['supervising_officer']."', probation_start='".$value['probation_start']."', probation_end='".$value['probation_end']."', status=1,source=2,created_by=0";
								// echo $sql;
								$query_insert = $this->db->query($sql);
								$this->releaseDb();


							}
						}
					}
					echo "\n\nTransferring to F5 T7 Done....";



					//F5T10(FEB) = F5T9(JAN) + F5T10(JAN) - F5T11(JAN)
					$this->db->reconnect();
					echo "\n\nTransferring to F5 T10 Started....";
					$sql = "SELECT * FROM F5T10 WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1";
					#echo $sql;
					$query = $this->db->query($sql);

					$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}

					$query = $this->db->query("SELECT *, disposed_decision as `submitted_decision`,disposed_date as `submitted_date`  FROM F5T9 WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1");

					
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}


					$this->db->reconnect();
					$array2 = array();
					$sql = "SELECT * FROM F5T11 WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1";
					$query = $this->db->query($sql);

					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array2, $value);
							}
							
						}
					}
					$result = $this->check_diff_multi($array1, $array2);
					
					foreach($result as $key => $value){
						$this->db->reconnect();
						$query_check = $this->db->query("SELECT docket_no FROM F5T10 WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."' AND status = 1");

						
						if($query_check){
							if($query_check->num_rows() > 0){
								echo "\n".$value['docket_no']." ALREADY EXISTS...";
							}else{
								//INSERT
								echo "\nINSERTING ".$value['docket_no']."...";
								$this->db->reconnect();
								$sql = "INSERT INTO F5T10 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', probationer = '".$value['probationer']."',docket_no='".$value['docket_no']."', submitted_decision = '".$value['submitted_decision'] ."' ,submitted_date = '".$value['submitted_date'] ."' ,supervising_officer = '".$value['supervising_officer'] ."', status=1,source=2,created_by=0";
								#echo $sql;
								$query_insert = $this->db->query($sql);
								$this->releaseDb();


							}
						}
					}
					echo "\n\nTransferring to F5 T10 Done....";
					//

					//F5 T9 ACTED to F5 T10
					/*$this->db->reconnect();
					echo "\n\nTransferring to F5 T10 Started....";
					echo "\n\n".$field_office;
					$sql = "SELECT * FROM F5T9 WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."'";
					#echo $sql;
					$query = $this->db->query($sql);

					$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}
					var_dump($array1);
					foreach($array1 as $key => $value){
						$this->db->reconnect();
						$query_check = $this->db->query("SELECT docket_no FROM F5T10 WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."'");

						
						if($query_check){
							if($query_check->num_rows() > 0){
								echo "\n".$value['docket_no']." ALREADY EXISTS...";
							}else{
								//INSERT
								$this->db->reconnect();
								$query_check2 = $this->db->query("SELECT docket_no FROM F5T11 WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$Y_M."'");
								if($query_check2){
									if($query_check2->num_rows() > 0){
										echo "\n".$value['docket_no']." ALREADY EXISTS...";
									}else{
										$datenow=date("Y-m-d H:i:s");
										echo "\nINSERTING ".$value['docket_no']."...";
										$this->db->reconnect();
										$sql = "INSERT INTO F5T10 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', probationer = '".$value['probationer']."',docket_no='".$value['docket_no']."', submitted_decision = '".$value['disposed_decision'] ."' ,submitted_date = '".$value['disposed_date'] ."' ,supervising_officer = NULL, status=1,source=2,created_by=0,created_date='".$datenow."'";
										#echo $sql;
										$query_insert = $this->db->query($sql);
									}
								}
								


							}
						}
					}
					echo "\n\nTransferring to F5 T10 Done....";
					*/


					//F5 T12 & T13
					$this->db->reconnect();
					echo "\n\nTransferring to F5 T12 Started....";
					$sql = "SELECT * FROM F5T12 WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1";
					#echo $sql;
					$query = $this->db->query($sql);

					$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}

					$sql = "SELECT * FROM F5T13_RCV WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1";
					#echo $sql;
					$query = $this->db->query($sql);

					
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}
					#var_dump($array1);

					$this->db->reconnect();
					$array2 = array();
					$sql = "SELECT * FROM F5T13_TERM WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1";
					#echo $sql;
					$query = $this->db->query($sql);

					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array2, $value);
							}
							
						}
					}
					$result = $this->check_diff_multi($array1, $array2);
					
					#var_dump($array2);
					#var_dump($result);
					foreach($result as $key => $value){
						$this->db->reconnect();
						$query_check = $this->db->query("SELECT docket_no FROM F5T12 WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."' AND status = 1");

						
						if($query_check){
							if($query_check->num_rows() > 0){
								echo "\n".$value['docket_no']." ALREADY EXISTS...";
							}else{
								//INSERT
								echo "\nINSERTING ".$value['docket_no']."...";
								$this->db->reconnect();
								$sql = "INSERT INTO F5T12 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', probationer = '".$value['probationer']."',docket_no='".$value['docket_no']."', referral_office = '".$value['referral_office'] ."' ,received_date = '".$value['received_date'] ."' ,case_classification = '".$value['case_classification'] ."' ,supervising_officer = '".$value['supervising_officer'] ."', status=1,source=2,created_by=0";
								#echo $sql;
								$query_insert = $this->db->query($sql);
								$this->releaseDb();


							}
						}
					}
					echo "\n\nTransferring to F5 T10 Done....";
					//

					//@F21

					//F21 T1-T2 -> T1
					//@F21

					//2022-02-27
					//F21 T1-T2 -> T1
					echo "\n\nTransferring to F21 T1 Started....";

					$query = $this->db->query("SELECT * FROM F21T1 WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}



					$query = $this->db->query("SELECT *, petitioner_name as `petitioner`, received_date as `date_rcv`, investigating_officer_name as `investigating_officer`  FROM F21T2_RCV WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}

					#var_dump($array1);

					$query = $this->db->query("SELECT * FROM F21T2_ACTED WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					$array2 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array2, $value);
							}
							
						}
					}
					#var_dump($array2);
					$result = $this->check_diff_multi($array1, $array2);
					#var_dump($result);
					foreach($result as $key => $value){
						$this->db->reconnect();
						$query_check = $this->db->query("SELECT docket_no FROM F21T1 WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and status = '1' and Y_M = '".$date_transfer."'");

						
						if($query_check){
							if($query_check->num_rows() > 0){
								echo "\n".$value['docket_no']." ALREADY EXISTS...";
							}else{
								//INSERT
								echo "\nINSERTING ".$value['docket_no']."...";
								$this->db->reconnect();
								$sql = "INSERT INTO F21T1 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', petitioner = '".$value['petitioner']."', date_rcv = '".$value['date_rcv'] ."' , investigating_officer='".$value['investigating_officer']."', status=1,source=2,created_by=0";
								// echo $sql;
								$query_insert = $this->db->query($sql);
								$this->releaseDb();


							}
						}
					}
					echo "\n\nTransferring to F21 T1 Done....";


					//F21 T3 & T4-> T3
					echo "\n\nTransferring to F21 T3 Started....";

					$query = $this->db->query("SELECT * FROM F21T3 WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}

					$query = $this->db->query("SELECT * FROM F21T2_ACTED WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}

					$query = $this->db->query("SELECT * FROM F21T4 WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					$array2 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array2, $value);
							}
							
						}
					}
					#var_dump($array2);
					$result = $this->check_diff_multi($array1, $array2);
					#var_dump($result);
					foreach($result as $key => $value){
						$this->db->reconnect();
						$query_check = $this->db->query("SELECT docket_no FROM F21T3 WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and status = '1' and Y_M = '".$date_transfer."'");

						
						if($query_check){
							if($query_check->num_rows() > 0){
								echo "\n".$value['docket_no']." ALREADY EXISTS...";
							}else{
								//INSERT
								echo "\nINSERTING ".$value['docket_no']."...";
								$this->db->reconnect();
								// $sql = "INSERT INTO F21T3 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', petitioner = '".$value['petitioner']."', psir_rec = '".$value['psir_rec'] ."' ,psir_date = '".$value['psir_date'] ."' ,manifest = '".$value['manifest'] ."' , investigating_officer='".$value['investigating_officer']."', status=1,source=2,created_by=0";
								// echo $sql;
								$sql = "INSERT INTO F21T3 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."',psir_date = '".$value['psir_date']."'";

								if (isset($value['petitioner'])) {
								    $sql .= ", petitioner = '".$value['petitioner']."'";
								}

								if (isset($value['psir_rec'])) {
								    $sql .= ", psir_rec = '".$value['psir_rec']."'";
								}

								if (isset($value['manifest'])) {
								    $sql .= ", manifest = '".$value['manifest']."'";
								}

								if (isset($value['investigating_officer'])) {
								    $sql .= ", investigating_officer = '".$value['investigating_officer']."'";
								}

								$sql .= ", status = 1, source = 2, created_by = 0";
								// echo $sql;
								$query_insert = $this->db->query($sql);
								$this->releaseDb();


							}
						}
					}
					echo "\n\nTransferring to F21 T3 Done....";

					echo "\n\nTransferring to F21 T5 Started....";

					$query = $this->db->query("SELECT * FROM F21T5 WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}

					$query = $this->db->query("SELECT * FROM F21T6_RCV WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}


					$query = $this->db->query("SELECT * FROM F21T6_CMPLTD WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					$array2 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array2, $value);
							}
							
						}
					}
					#var_dump($array2);
					$result = $this->check_diff_multi($array1, $array2);
					#var_dump($result);
					foreach($result as $key => $value){
						$this->db->reconnect();
						$query_check = $this->db->query("SELECT docket_no FROM F21T5 WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and status = '1' and Y_M = '".$date_transfer."' and status = 1");

						
						if($query_check){
							if($query_check->num_rows() > 0){
								echo "\n".$value['docket_no']." ALREADY EXISTS...";
							}else{
								//INSERT
								echo "\nINSERTING ".$value['docket_no']."...";
								$this->db->reconnect();
								$sql = "INSERT INTO F21T5 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', petitioner = '".$value['petitioner']."', referring_office = '".$value['referring_office'] ."' ,received_date = '".$value['received_date'] ."' ,reasons = '".$value['reasons'] ."' , investigating_officer='".$value['investigating_officer']."', status=1,source=2,created_by=0";
								// echo $sql;
								$query_insert = $this->db->query($sql);
								$this->releaseDb();


							}
						}
					}
					echo "\n\nTransferring to F21 T5 Done....";


					echo "\n\nTransferring to F21 T7 Pardon Started....";

					$query = $this->db->query("SELECT * FROM F21T7_PARDON WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}

					$query = $this->db->query("SELECT * FROM F21T8_PARDON WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}



					$query = $this->db->query("SELECT * FROM F21T11_PARDON WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					$array2 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array2, $value);
							}
							
						}
					}

					$query = $this->db->query("SELECT * FROM F21T13_PARDON WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					//$array2 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array2, $value);
							}
							
						}
					}

					#var_dump($array2);
					$result = $this->check_diff_multi($array1, $array2);
					#var_dump($result);
					foreach($result as $key => $value){
						$this->db->reconnect();
						$query_check = $this->db->query("SELECT docket_no FROM F21T7_PARDON WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and status = '1' and Y_M = '".$date_transfer."' and status = 1");
						
						if($query_check){
							if($query_check->num_rows() > 0){
								echo "\n".$value['docket_no']." ALREADY EXISTS...";
							}else{
								//INSERT
								echo "\nINSERTING ".$value['docket_no']."...";
								$this->db->reconnect();
								$sql = "INSERT INTO F21T7_PARDON SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', probationer = '".$value['probationer']."', case_classification = '".$value['case_classification'] ."' ,received_date = '".$value['received_date'] ."' ,probation_start = '".$value['probation_start'] ."' , probation_end = '".$value['probation_end'] ."' , supervising_officer='".$value['supervising_officer']."', status=1,source=2,created_by=0";
								// echo $sql;
								$query_insert = $this->db->query($sql);
								$this->releaseDb();


							}
						}
					}
					echo "\n\nTransferring to F21 T7 PARDON Done....";

					echo "\n\nTransferring to F21 T7 PAROL Started....";

					$query = $this->db->query("SELECT * FROM F21T7_PAROL WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}

					$query = $this->db->query("SELECT * FROM F21T8_PAROL WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}



					$query = $this->db->query("SELECT * FROM F21T11_PAROL WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					$array2 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array2, $value);
							}
							
						}
					}
					$query = $this->db->query("SELECT * FROM F21T13_PAROL WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					//$array2 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array2, $value);
							}
							
						}
					}

					#var_dump($array2);
					$result = $this->check_diff_multi($array1, $array2);
					#var_dump($result);
					foreach($result as $key => $value){
						$this->db->reconnect();
						$query_check = $this->db->query("SELECT docket_no FROM F21T7_PAROL WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."' and status = '1' and status = 1");

						
						if($query_check){
							if($query_check->num_rows() > 0){
								echo "\n".$value['docket_no']." ALREADY EXISTS...";
							}else{
								//INSERT
								echo "\nINSERTING ".$value['docket_no']."...";
								$this->db->reconnect();
								$sql = "INSERT INTO F21T7_PAROL SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', probationer = '".$value['probationer']."', case_classification = '".$value['case_classification'] ."' ,received_date = '".$value['received_date'] ."' ,probation_start = '".$value['probation_start'] ."' , probation_end = '".$value['probation_end'] ."' , supervising_officer='".$value['supervising_officer']."', status=1,source=2,created_by=0";
								// echo $sql;
								$query_insert = $this->db->query($sql);
								$this->releaseDb();


							}
						}
					}
					echo "\n\nTransferring to F21 T7 PAROL Done....";


					echo "\n\nTransferring to F21 T10 PAROL Started....";

					$query = $this->db->query("SELECT * FROM F21T10_PAROL WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}

					
					$query = $this->db->query("SELECT *, disposed_decision as `submitted_decision`,disposed_date as `submitted_date` FROM F21T9_PAROL WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
						}
					}

					$query = $this->db->query("SELECT * FROM F21T11_PAROL WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					$array2 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array2, $value);
							}
							
						}
					}
					#var_dump($array2);
					$result = $this->check_diff_multi($array1, $array2);
					#var_dump($result);
					foreach($result as $key => $value){
						$this->db->reconnect();
						$query_check = $this->db->query("SELECT docket_no FROM F21T10_PAROL WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."' and status = '1' and status = 1");

						
						if($query_check){
							if($query_check->num_rows() > 0){
								echo "\n".$value['docket_no']." ALREADY EXISTS...";
							}else{
								//INSERT
								echo "\nINSERTING ".$value['docket_no']."...";
								$this->db->reconnect();
								$sql = "INSERT INTO F21T10_PAROL SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', probationer = '".$value['probationer']."', submitted_decision = '".$value['submitted_decision'] ."' ,submitted_date = '".$value['submitted_date'] ."' , supervising_officer='".$value['supervising_officer']."', status=1,source=2,created_by=0";
								// echo $sql;
								$query_insert = $this->db->query($sql);
								$this->releaseDb();


							}
						}
					}
					echo "\n\nTransferring to F21 T10 PAROL Done....";

					echo "\n\nTransferring to F21 T10 PARDON Started....";

					$query = $this->db->query("SELECT * FROM F21T10_PARDON WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}

					
					$query = $this->db->query("SELECT *, disposed_decision as `submitted_decision`,disposed_date as `submitted_date` FROM F21T9_PARDON WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
						}
					}

					$query = $this->db->query("SELECT * FROM F21T11_PARDON WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					$array2 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array2, $value);
							}
							
						}
					}
					#var_dump($array2);
					$result = $this->check_diff_multi($array1, $array2);
					#var_dump($result);
					foreach($result as $key => $value){
						$this->db->reconnect();
						$query_check = $this->db->query("SELECT docket_no FROM F21T10_PARDON WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."' and status = '1' and status = 1");

						
						if($query_check){
							if($query_check->num_rows() > 0){
								echo "\n".$value['docket_no']." ALREADY EXISTS...";
							}else{
								//INSERT
								echo "\nINSERTING ".$value['docket_no']."...";
								$this->db->reconnect();
								$sql = "INSERT INTO F21T10_PARDON SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', probationer = '".$value['probationer']."', submitted_decision = '".$value['submitted_decision'] ."' ,submitted_date = '".$value['submitted_date'] ."' , supervising_officer='".$value['supervising_officer']."', status=1,source=2,created_by=0";
								// echo $sql;
								$query_insert = $this->db->query($sql);
								$this->releaseDb();


							}
						}
					}
					echo "\n\nTransferring to F21 T10 PARDON Done....";


					echo "\n\nTransferring to F21 T12 PAROL Started....";

					$query = $this->db->query("SELECT * FROM F21T12_PAROL WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}


					$query = $this->db->query("SELECT * FROM F21T13_PAROL WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					$array2 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array2, $value);
							}
							
						}
					}
					#var_dump($array2);
					$result = $this->check_diff_multi($array1, $array2);
					#var_dump($result);
					foreach($result as $key => $value){
						$this->db->reconnect();
						$query_check = $this->db->query("SELECT docket_no FROM F21T12_PAROL WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."' and status = '1' and status = 1");

						
						if($query_check){
							if($query_check->num_rows() > 0){
								echo "\n".$value['docket_no']." ALREADY EXISTS...";
							}else{
								//INSERT
								echo "\nINSERTING ".$value['docket_no']."...";
								$this->db->reconnect();
								$sql = "INSERT INTO F21T12_PAROL SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', probationer = '".$value['probationer']."', submitted_decision = '".$value['submitted_decision'] ."' ,submitted_date = '".$value['submitted_date'] ."' , supervising_officer='".$value['supervising_officer']."', status=1,source=2,created_by=0";
								// echo $sql;
								$query_insert = $this->db->query($sql);
								$this->releaseDb();


							}
						}
					}
					echo "\n\nTransferring to F21 T12 PAROL Done....";


					echo "\n\nTransferring to F21 T12 PARDON Started....";

					$query = $this->db->query("SELECT * FROM F21T12_PARDON WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}


					$query = $this->db->query("SELECT * FROM F21T13_PARDON WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					$array2 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array2, $value);
							}
							
						}
					}
					#var_dump($array2);
					$result = $this->check_diff_multi($array1, $array2);
					#var_dump($result);
					foreach($result as $key => $value){
						$this->db->reconnect();
						$query_check = $this->db->query("SELECT docket_no FROM F21T12_PARDON WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."' and status = '1' and status = 1");

						
						if($query_check){
							if($query_check->num_rows() > 0){
								echo "\n".$value['docket_no']." ALREADY EXISTS...";
							}else{
								//INSERT
								echo "\nINSERTING ".$value['docket_no']."...";
								$this->db->reconnect();
								$sql = "INSERT INTO F21T12_PARDON SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', probationer = '".$value['probationer']."', submitted_decision = '".$value['submitted_decision'] ."' ,submitted_date = '".$value['submitted_date'] ."' , supervising_officer='".$value['supervising_officer']."', status=1,source=2,created_by=0";
								// echo $sql;
								$query_insert = $this->db->query($sql);
								$this->releaseDb();


							}
						}
					}
					echo "\n\nTransferring to F21 T12 PARDON Done....";


					echo "\n\nTransferring to F21 T14 PAROL Started....";

					$query = $this->db->query("SELECT * FROM F21T14_PAROL WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							echo "\F21T14_PAROL\n";
							$data = $query->result_array();
							var_dump($data);
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}

					$query = $this->db->query("SELECT * FROM F21T15_RCV_PAROL WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					#$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							echo "\nF21T15_RCV_PAROL\n";
							$data = $query->result_array();
							var_dump($data);
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}


					$query = $this->db->query("SELECT * FROM F21T15_TERM_PAROL WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' and status = '1'");

					$array2 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array2, $value);
							}
							
						}
					}
					#var_dump($array2);
					$result = $this->check_diff_multi($array1, $array2);
					#var_dump($result);
					foreach($result as $key => $value){
						$this->db->reconnect();
						$query_check = $this->db->query("SELECT docket_no FROM F21T14_PAROL WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."' and status = 1");

						
						if($query_check){
							if($query_check->num_rows() > 0){
								echo "\n".$value['docket_no']." ALREADY EXISTS...";
							}else{
								//INSERT
								echo "\nINSERTING ".$value['docket_no']."...";
								$this->db->reconnect();
								// $sql = "INSERT INTO F21T14_PAROL SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', probationer = '".$value['probationer']."', referral_office = '".$value['referral_office'] ."' ,received_date = '".$value['received_date'] ."' , case_classification = '".$value['case_classification'] ."' , supervising_officer='".$value['supervising_officer']."', ". (isset($value['reasons']) ? "reasons='".$value['reasons']."" : "")."', status=1,source=2,created_by=0";
						$sql = "INSERT INTO F21T14_PAROL SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', probationer = '".$value['probationer']."', referral_office = '".$value['referral_office'] ."' ,received_date = '".$value['received_date'] ."' , case_classification = '".$value['case_classification'] ."' , supervising_officer='".$value['supervising_officer']."'";

						if (isset($value['reasons'])) {
						    $sql .= ", reasons = '".$value['reasons']."'";
						}

						$sql .= ", status = 1, source = 2, created_by = 0";
								// echo $sql;
								$query_insert = $this->db->query($sql);
								$this->releaseDb();


							}
						}
					}
					echo "\n\nTransferring to F21 T14 PAROL Done....";

					echo "\n\nTransferring to F21 T14 PARDON Started....";

					$query = $this->db->query("SELECT * FROM F21T14_PARDON WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' and status = '1'");

					$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}

					$query = $this->db->query("SELECT * FROM F21T15_RCV_PARDON WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' and status = '1'");

					#$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}


					$query = $this->db->query("SELECT * FROM F21T15_TERM_PARDON WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					$array2 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array2, $value);
							}
							
						}
					}
					#var_dump($array2);
					$result = $this->check_diff_multi($array1, $array2);
					#var_dump($result);
					foreach($result as $key => $value){
						$this->db->reconnect();
						$query_check = $this->db->query("SELECT docket_no FROM F21T14_PARDON WHERE field_office = '".$field_office."' and status = '1' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."'");

						
						if($query_check){
							if($query_check->num_rows() > 0){
								echo "\n".$value['docket_no']." ALREADY EXISTS...";
							}else{
								//INSERT
								echo "\nINSERTING ".$value['docket_no']."...";
								$this->db->reconnect();
								$sql = "INSERT INTO F21T14_PARDON SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', probationer = '".$value['probationer']."', referral_office = '".$value['referral_office'] ."' ,received_date = '".$value['received_date'] ."' , case_classification = '".$value['case_classification'] ."' , supervising_officer='".$value['supervising_officer']."', status=1,source=2,created_by=0";
								// echo $sql;
								$query_insert = $this->db->query($sql);
								$this->releaseDb();


							}
						}
					}
					echo "\n\nTransferring to F21 T14 PARDON Done....";

				}
			}
		}

		public function migrate_offline_cron()
		{
			$payload = (object)array("USER_LEVEL_ID"=>0,"FIELD_OFFICE"=>0);
			$fieldOffice = json_decode($this->Pis_model->getAllFieldOffices($payload));
			$datenow = date("Y-m-d H:i:s");
			#var_dump($fieldOffice);
			if($fieldOffice->status == "SUCCESS"){
				foreach($fieldOffice->payload as $keyFO => $valFO){
					#echo $valFO->NAME;
				
				/**/
					
					$field_office = $valFO->NAME;
					$Y_M = $_GET['date'];
					echo "\nTransferring to F5 T1 Started....";
					$query = $this->db->query("SELECT docket_no,petitioner_name as `petitioner`,received_date as `date_rcv`,investigating_officer_name as `investigating_officer`,field_office FROM F5T2_RCV WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1");

					$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}
					$this->db->reconnect();
					$query = $this->db->query("SELECT docket_no,petitioner,date_rcv,investigating_officer,field_office FROM F5T1 WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1");

					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}

					$this->db->reconnect();
					//F5 T2 (INSERT TO T1)
					$query = $this->db->query("SELECT docket_no,petitioner_name as `petitioner` FROM F5T2_ACTED WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1");

					$array2 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array2, $value);
							}
							
						}
					}
					$this->db->reconnect();
					$query = $this->db->query("SELECT docket_no,petitioner_name as `petitioner` FROM F5T2_NOTACTED WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1");

					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array2, $value);
							}
							
						}
					}

					$result = $this->check_diff_multi($array1, $array2);

					$curr_date = strtotime(date($Y_M."-01"));
					#echo $curr_date;
					$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
					echo "\nTransferring to date: ".$date_transfer."\n";

					foreach($result as $key => $value){
						$this->db->reconnect();
						$query_check = $this->db->query("SELECT docket_no FROM F5T1 WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."' AND status = 1");

						
						if($query_check){
							if($query_check->num_rows() > 0){
								echo "\n".$value['docket_no']." ALREADY EXISTS...";
							}else{
								echo "\nINSERTING ".$value['docket_no']."...";
								$this->db->reconnect();
								
								// $sql = "INSERT INTO F5T1 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', petitioner = '".$value['petitioner']."',docket_no='".$value['docket_no']."', date_rcv = '".$value['date_rcv'] ."' , investigating_officer='".$value['investigating_officer']."', status=1,source=2,created_by=0";
								// #echo $sql;
								// $query_insert = $this->db->query($sql);
								
								$sql = "INSERT INTO F5T1 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', date_rcv = '".$value['date_rcv']."'";

								$optionalFields = [
								    'petitioner',
								    'investigating_officer'
								];

								foreach ($optionalFields as $field) {
								    if (isset($value[$field])) {
								        $sql .= ", $field = '".$value[$field]."'";
								    }
								}

								$sql .= ", status = 1, source = 2, created_by = 0";
								$query_insert = $this->db->query($sql);
								$this->releaseDb();


							}
						}
					}
					echo "\n\nTransferring to F5 T1 Done....";


					//F5 T2 ACTED to T3
					echo "\n\nTransferring from F5 T2 Acted to F5 T3 Started....";

					$query = $this->db->query("SELECT * FROM F5T2_ACTED WHERE field_office = '".$field_office."' and transfer_date is NULL and Y_M = '".$Y_M."' AND status = 1");

					$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}
					foreach($array1 as $key => $value){
						
						$this->db->reconnect();
						$query_check = $this->db->query("SELECT docket_no FROM F5T3 WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."' AND status = 1");

						
						if($query_check){
							if($query_check->num_rows() > 0){
								echo "\n".$value['docket_no']." ALREADY EXISTS...";
							}else{

								$this->db->reconnect();
								$query_check2 = $this->db->query("SELECT docket_no FROM F5T4 WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$Y_M."' and status = 1");

								if($query_check2){
									if($query_check2->num_rows() > 0){
										echo "\n".$value['docket_no']." ALREADY EXISTS...";
									}else{

										//INSERT
										$datenow = date("Y-m-d H:i:s");
										echo "\nINSERTING ".$value['docket_no']."...";
										$this->db->reconnect();
										$sql = "INSERT INTO F5T3 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', petitioner = '".$value['petitioner_name']."',docket_no='".$value['docket_no']."', psir_rec = '".$value['ppo_recommendation'] ."' ,psir_date = '".$value['psir_date'] ."' ,manifest = '".$value['manifest_date'] ."' , investigating_officer=NULL, status=1,source=2,created_by=0,created_date='".$datenow."'";
										$query_insert = $this->db->query($sql);
								$this->releaseDb();

									}
								}

							}
						}
					}


					//F5 T4 & T3
					echo "\n\nTransferring to F5 T3 Started....";

					$query = $this->db->query("SELECT * FROM F5T3 WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1");

					$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}

					$this->db->reconnect();
					$array2 = array();
					$query = $this->db->query("SELECT * FROM F5T4 WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1");

					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array2, $value);
							}
							
						}
					}
					$result = $this->check_diff_multi($array1, $array2);
					foreach($result as $key => $value){
						$this->db->reconnect();
						$query_check = $this->db->query("SELECT docket_no FROM F5T3 WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."' AND status = 1");

						
						if($query_check){
							if($query_check->num_rows() > 0){
								echo "\n".$value['docket_no']." ALREADY EXISTS...";
							}else{
								//INSERT
								echo "\nINSERTING ".$value['docket_no']."...";
								$this->db->reconnect();
								$sql = "INSERT INTO F5T3 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', petitioner = '".$value['petitioner']."',docket_no='".$value['docket_no']."', psir_rec = '".$value['psir_rec'] ."' ,psir_date = '".$value['psir_date'] ."' ,manifest = '".$value['manifest'] ."' , investigating_officer='".$value['investigating_officer']."', status=1,source=2,created_by=0";
								$query_insert = $this->db->query($sql);
								$this->releaseDb();


							}
						}
					}
					echo "\n\nTransferring to F5 T3 Done....";
					//

					//F5 T5 & T6
					echo "\n\nTransferring to F5 T5 Started....";

					$query = $this->db->query("SELECT docket_no,petitioner,received_date ,investigating_officer,field_office,referring_office,reasons FROM F5T5 WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1");

					$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}


					$query = $this->db->query("SELECT docket_no,petitioner,received_date ,investigating_officer,field_office,referring_office,reasons FROM F5T6_RCV WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1");

					
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}

					#var_dump($array1);

					$query = $this->db->query("SELECT docket_no,petitioner FROM F5T6_CMPLTD WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1");

					$array2 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array2, $value);
							}
							
						}
					}
					#var_dump($array2);
					$result = $this->check_diff_multi($array1, $array2);
					#var_dump($result);


					foreach($result as $key => $value){
						$this->db->reconnect();
						$query_check = $this->db->query("SELECT docket_no FROM F5T5 WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."' AND status = 1");

						
						if($query_check){
							if($query_check->num_rows() > 0){
								echo "\n".$value['docket_no']." ALREADY EXISTS...";
							}else{
								echo "\nINSERTING ".$value['docket_no']."...";
								$this->db->reconnect();
								$sql = "INSERT INTO F5T5 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', received_date = '".$value['received_date']."'";

								if (isset($value['petitioner'])) {
								    $sql .= ", petitioner = '".$value['petitioner']."'";
								}

								if (isset($value['investigating_officer'])) {
								    $sql .= ", investigating_officer='".$value['investigating_officer']."'";
								}

								if (isset($value['reasons'])) {
								    $sql .= ", reasons='".$value['reasons']."'";
								}

								$sql .= ", referring_office='".$value['referring_office']."', status=1, source=2, created_by=0";

								$query_insert = $this->db->query($sql);
								$this->releaseDb();

							}
						}
					}
					echo "\n\nTransferring to F5 T5 Done....";


					//F5T7(FEB) = F5T7(JAN) + F5T8(JAN) - F5T11 (JAN)
					echo "\n\nTransferring to F5 T7 Started....";

					$query = $this->db->query("SELECT * FROM F5T7 WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1");

					$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
						}
					}

					$query = $this->db->query("SELECT * FROM F5T8 WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1");

					
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}

					#var_dump($array1);

					$query = $this->db->query("SELECT * FROM F5T11 WHERE field_office = '".$field_office."' and disposed_decision != 'Extension of Probation Period' and Y_M = '".$Y_M."' AND status = 1");

					$array2 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array2, $value);
							}
							
						}
					}
					#var_dump($array2);
					$result = $this->check_diff_multi($array1, $array2);
					#var_dump($result);
					foreach($result as $key => $value){
						$this->db->reconnect();
						$query_check = $this->db->query("SELECT docket_no FROM F5T7 WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."' AND status = 1");

						
						if($query_check){
							if($query_check->num_rows() > 0){
								echo "\n".$value['docket_no']." ALREADY EXISTS...";
							}else{
								//INSERT
								echo "\nINSERTING ".$value['docket_no']."...";
								$this->db->reconnect();
								$sql = "INSERT INTO F5T7 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', probationer = '".$value['probationer']."',case_classification='".$value['case_classification']."', received_date = '".$value['received_date'] ."' , supervising_officer='".$value['supervising_officer']."', probation_start='".$value['probation_start']."', probation_end='".$value['probation_end']."', status=1,source=2,created_by=0";
								// echo $sql;
								$query_insert = $this->db->query($sql);
								$this->releaseDb();


							}
						}
					}
					echo "\n\nTransferring to F5 T7 Done....";



					//F5T10(FEB) = F5T9(JAN) + F5T10(JAN) - F5T11(JAN)
					$this->db->reconnect();
					echo "\n\nTransferring to F5 T10 Started....";
					$sql = "SELECT * FROM F5T10 WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1";
					#echo $sql;
					$query = $this->db->query($sql);

					$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}

					$query = $this->db->query("SELECT *, disposed_decision as `submitted_decision`,disposed_date as `submitted_date`  FROM F5T9 WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1");

					
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}


					$this->db->reconnect();
					$array2 = array();
					$sql = "SELECT * FROM F5T11 WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1";
					$query = $this->db->query($sql);

					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array2, $value);
							}
							
						}
					}
					$result = $this->check_diff_multi($array1, $array2);
					
					foreach($result as $key => $value){
						$this->db->reconnect();
						$query_check = $this->db->query("SELECT docket_no FROM F5T10 WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."' AND status = 1");

						
						if($query_check){
							if($query_check->num_rows() > 0){
								echo "\n".$value['docket_no']." ALREADY EXISTS...";
							}else{
								//INSERT
								echo "\nINSERTING ".$value['docket_no']."...";
								$this->db->reconnect();
								$sql = "INSERT INTO F5T10 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', probationer = '".$value['probationer']."',docket_no='".$value['docket_no']."', submitted_decision = '".$value['submitted_decision'] ."' ,submitted_date = '".$value['submitted_date'] ."' ,supervising_officer = '".$value['supervising_officer'] ."', status=1,source=2,created_by=0";
								#echo $sql;
								$query_insert = $this->db->query($sql);
								$this->releaseDb();


							}
						}
					}
					echo "\n\nTransferring to F5 T10 Done....";
					//

					//F5 T9 ACTED to F5 T10
					/*$this->db->reconnect();
					echo "\n\nTransferring to F5 T10 Started....";
					echo "\n\n".$field_office;
					$sql = "SELECT * FROM F5T9 WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."'";
					#echo $sql;
					$query = $this->db->query($sql);

					$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}
					var_dump($array1);
					foreach($array1 as $key => $value){
						$this->db->reconnect();
						$query_check = $this->db->query("SELECT docket_no FROM F5T10 WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."'");

						
						if($query_check){
							if($query_check->num_rows() > 0){
								echo "\n".$value['docket_no']." ALREADY EXISTS...";
							}else{
								//INSERT
								$this->db->reconnect();
								$query_check2 = $this->db->query("SELECT docket_no FROM F5T11 WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$Y_M."'");
								if($query_check2){
									if($query_check2->num_rows() > 0){
										echo "\n".$value['docket_no']." ALREADY EXISTS...";
									}else{
										$datenow=date("Y-m-d H:i:s");
										echo "\nINSERTING ".$value['docket_no']."...";
										$this->db->reconnect();
										$sql = "INSERT INTO F5T10 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', probationer = '".$value['probationer']."',docket_no='".$value['docket_no']."', submitted_decision = '".$value['disposed_decision'] ."' ,submitted_date = '".$value['disposed_date'] ."' ,supervising_officer = NULL, status=1,source=2,created_by=0,created_date='".$datenow."'";
										#echo $sql;
										$query_insert = $this->db->query($sql);
									}
								}
								


							}
						}
					}
					echo "\n\nTransferring to F5 T10 Done....";
					*/


					//F5 T12 & T13
					$this->db->reconnect();
					echo "\n\nTransferring to F5 T12 Started....";
					$sql = "SELECT * FROM F5T12 WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1";
					#echo $sql;
					$query = $this->db->query($sql);

					$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}

					$sql = "SELECT * FROM F5T13_RCV WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1";
					#echo $sql;
					$query = $this->db->query($sql);

					
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}
					#var_dump($array1);

					$this->db->reconnect();
					$array2 = array();
					$sql = "SELECT * FROM F5T13_TERM WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' AND status = 1";
					#echo $sql;
					$query = $this->db->query($sql);

					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array2, $value);
							}
							
						}
					}
					$result = $this->check_diff_multi($array1, $array2);
					
					#var_dump($array2);
					#var_dump($result);
					foreach($result as $key => $value){
						$this->db->reconnect();
						$query_check = $this->db->query("SELECT docket_no FROM F5T12 WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."' AND status = 1");

						
						if($query_check){
							if($query_check->num_rows() > 0){
								echo "\n".$value['docket_no']." ALREADY EXISTS...";
							}else{
								//INSERT
								echo "\nINSERTING ".$value['docket_no']."...";
								$this->db->reconnect();
								$sql = "INSERT INTO F5T12 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', probationer = '".$value['probationer']."',docket_no='".$value['docket_no']."', referral_office = '".$value['referral_office'] ."' ,received_date = '".$value['received_date'] ."' ,case_classification = '".$value['case_classification'] ."' ,supervising_officer = '".$value['supervising_officer'] ."', status=1,source=2,created_by=0";
								#echo $sql;
								$query_insert = $this->db->query($sql);
								$this->releaseDb();


							}
						}
					}
					echo "\n\nTransferring to F5 T10 Done....";
					//

					//@F21

					//F21 T1-T2 -> T1
					//@F21

					//2022-02-27
					//F21 T1-T2 -> T1
					echo "\n\nTransferring to F21 T1 Started....";

					$query = $this->db->query("SELECT * FROM F21T1 WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}



					$query = $this->db->query("SELECT *, petitioner_name as `petitioner`, received_date as `date_rcv`, investigating_officer_name as `investigating_officer`  FROM F21T2_RCV WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}

					#var_dump($array1);

					$query = $this->db->query("SELECT * FROM F21T2_ACTED WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					$array2 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array2, $value);
							}
							
						}
					}
					#var_dump($array2);
					$result = $this->check_diff_multi($array1, $array2);
					#var_dump($result);
					foreach($result as $key => $value){
						$this->db->reconnect();
						$query_check = $this->db->query("SELECT docket_no FROM F21T1 WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and status = '1' and Y_M = '".$date_transfer."'");

						
						if($query_check){
							if($query_check->num_rows() > 0){
								echo "\n".$value['docket_no']." ALREADY EXISTS...";
							}else{
								//INSERT
								echo "\nINSERTING ".$value['docket_no']."...";
								$this->db->reconnect();
								$sql = "INSERT INTO F21T1 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', petitioner = '".$value['petitioner']."', date_rcv = '".$value['date_rcv'] ."' , investigating_officer='".$value['investigating_officer']."', status=1,source=2,created_by=0";
								// echo $sql;
								$query_insert = $this->db->query($sql);
								$this->releaseDb();


							}
						}
					}
					echo "\n\nTransferring to F21 T1 Done....";


					//F21 T3 & T4-> T3
					echo "\n\nTransferring to F21 T3 Started....";

					$query = $this->db->query("SELECT * FROM F21T3 WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}

					$query = $this->db->query("SELECT * FROM F21T2_ACTED WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}

					$query = $this->db->query("SELECT * FROM F21T4 WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					$array2 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array2, $value);
							}
							
						}
					}
					#var_dump($array2);
					$result = $this->check_diff_multi($array1, $array2);
					#var_dump($result);
					foreach($result as $key => $value){
						$this->db->reconnect();
						$query_check = $this->db->query("SELECT docket_no FROM F21T3 WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and status = '1' and Y_M = '".$date_transfer."'");

						
						if($query_check){
							if($query_check->num_rows() > 0){
								echo "\n".$value['docket_no']." ALREADY EXISTS...";
							}else{
								//INSERT
								echo "\nINSERTING ".$value['docket_no']."...";
								$this->db->reconnect();
								// $sql = "INSERT INTO F21T3 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', petitioner = '".$value['petitioner']."', psir_rec = '".$value['psir_rec'] ."' ,psir_date = '".$value['psir_date'] ."' ,manifest = '".$value['manifest'] ."' , investigating_officer='".$value['investigating_officer']."', status=1,source=2,created_by=0";
								// echo $sql;
								$sql = "INSERT INTO F21T3 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."',psir_date = '".$value['psir_date']."'";

								if (isset($value['petitioner'])) {
								    $sql .= ", petitioner = '".$value['petitioner']."'";
								}

								if (isset($value['psir_rec'])) {
								    $sql .= ", psir_rec = '".$value['psir_rec']."'";
								}

								if (isset($value['manifest'])) {
								    $sql .= ", manifest = '".$value['manifest']."'";
								}

								if (isset($value['investigating_officer'])) {
								    $sql .= ", investigating_officer = '".$value['investigating_officer']."'";
								}

								$sql .= ", status = 1, source = 2, created_by = 0";
								// echo $sql;
								$query_insert = $this->db->query($sql);
								$this->releaseDb();


							}
						}
					}
					echo "\n\nTransferring to F21 T3 Done....";

					echo "\n\nTransferring to F21 T5 Started....";

					$query = $this->db->query("SELECT * FROM F21T5 WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}

					$query = $this->db->query("SELECT * FROM F21T6_RCV WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}


					$query = $this->db->query("SELECT * FROM F21T6_CMPLTD WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					$array2 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array2, $value);
							}
							
						}
					}
					#var_dump($array2);
					$result = $this->check_diff_multi($array1, $array2);
					#var_dump($result);
					foreach($result as $key => $value){
						$this->db->reconnect();
						$query_check = $this->db->query("SELECT docket_no FROM F21T5 WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and status = '1' and Y_M = '".$date_transfer."'");

						
						if($query_check){
							if($query_check->num_rows() > 0){
								echo "\n".$value['docket_no']." ALREADY EXISTS...";
							}else{
								//INSERT
								echo "\nINSERTING ".$value['docket_no']."...";
								$this->db->reconnect();
								$sql = "INSERT INTO F21T5 SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', petitioner = '".$value['petitioner']."', referring_office = '".$value['referring_office'] ."' ,received_date = '".$value['received_date'] ."' ,reasons = '".$value['reasons'] ."' , investigating_officer='".$value['investigating_officer']."', status=1,source=2,created_by=0";
								// echo $sql;
								$query_insert = $this->db->query($sql);
								$this->releaseDb();


							}
						}
					}
					echo "\n\nTransferring to F21 T5 Done....";


					echo "\n\nTransferring to F21 T7 Pardon Started....";

					$query = $this->db->query("SELECT * FROM F21T7_PARDON WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}

					$query = $this->db->query("SELECT * FROM F21T8_PARDON WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}



					$query = $this->db->query("SELECT * FROM F21T11_PARDON WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					$array2 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array2, $value);
							}
							
						}
					}

					$query = $this->db->query("SELECT * FROM F21T13_PARDON WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					//$array2 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array2, $value);
							}
							
						}
					}

					#var_dump($array2);
					$result = $this->check_diff_multi($array1, $array2);
					#var_dump($result);
					foreach($result as $key => $value){
						$this->db->reconnect();
						$query_check = $this->db->query("SELECT docket_no FROM F21T7_PARDON WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and status = '1' and Y_M = '".$date_transfer."'");
						
						if($query_check){
							if($query_check->num_rows() > 0){
								echo "\n".$value['docket_no']." ALREADY EXISTS...";
							}else{
								//INSERT
								echo "\nINSERTING ".$value['docket_no']."...";
								$this->db->reconnect();
								$sql = "INSERT INTO F21T7_PARDON SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', probationer = '".$value['probationer']."', case_classification = '".$value['case_classification'] ."' ,received_date = '".$value['received_date'] ."' ,probation_start = '".$value['probation_start'] ."' , probation_end = '".$value['probation_end'] ."' , supervising_officer='".$value['supervising_officer']."', status=1,source=2,created_by=0";
								// echo $sql;
								$query_insert = $this->db->query($sql);
								$this->releaseDb();


							}
						}
					}
					echo "\n\nTransferring to F21 T7 PARDON Done....";

					echo "\n\nTransferring to F21 T7 PAROL Started....";

					$query = $this->db->query("SELECT * FROM F21T7_PAROL WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}

					$query = $this->db->query("SELECT * FROM F21T8_PAROL WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}



					$query = $this->db->query("SELECT * FROM F21T11_PAROL WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					$array2 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array2, $value);
							}
							
						}
					}
					$query = $this->db->query("SELECT * FROM F21T13_PAROL WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					//$array2 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array2, $value);
							}
							
						}
					}

					#var_dump($array2);
					$result = $this->check_diff_multi($array1, $array2);
					#var_dump($result);
					foreach($result as $key => $value){
						$this->db->reconnect();
						$query_check = $this->db->query("SELECT docket_no FROM F21T7_PAROL WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."' and status = '1'");

						
						if($query_check){
							if($query_check->num_rows() > 0){
								echo "\n".$value['docket_no']." ALREADY EXISTS...";
							}else{
								//INSERT
								echo "\nINSERTING ".$value['docket_no']."...";
								$this->db->reconnect();
								$sql = "INSERT INTO F21T7_PAROL SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', probationer = '".$value['probationer']."', case_classification = '".$value['case_classification'] ."' ,received_date = '".$value['received_date'] ."' ,probation_start = '".$value['probation_start'] ."' , probation_end = '".$value['probation_end'] ."' , supervising_officer='".$value['supervising_officer']."', status=1,source=2,created_by=0";
								// echo $sql;
								$query_insert = $this->db->query($sql);
								$this->releaseDb();


							}
						}
					}
					echo "\n\nTransferring to F21 T7 PAROL Done....";


					echo "\n\nTransferring to F21 T10 PAROL Started....";

					$query = $this->db->query("SELECT * FROM F21T10_PAROL WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}

					
					$query = $this->db->query("SELECT *, disposed_decision as `submitted_decision`,disposed_date as `submitted_date` FROM F21T9_PAROL WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
						}
					}

					$query = $this->db->query("SELECT * FROM F21T11_PAROL WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					$array2 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array2, $value);
							}
							
						}
					}
					#var_dump($array2);
					$result = $this->check_diff_multi($array1, $array2);
					#var_dump($result);
					foreach($result as $key => $value){
						$this->db->reconnect();
						$query_check = $this->db->query("SELECT docket_no FROM F21T10_PAROL WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."' and status = '1'");

						
						if($query_check){
							if($query_check->num_rows() > 0){
								echo "\n".$value['docket_no']." ALREADY EXISTS...";
							}else{
								//INSERT
								echo "\nINSERTING ".$value['docket_no']."...";
								$this->db->reconnect();
								$sql = "INSERT INTO F21T10_PAROL SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', probationer = '".$value['probationer']."', submitted_decision = '".$value['submitted_decision'] ."' ,submitted_date = '".$value['submitted_date'] ."' , supervising_officer='".$value['supervising_officer']."', status=1,source=2,created_by=0";
								// echo $sql;
								$query_insert = $this->db->query($sql);
								$this->releaseDb();


							}
						}
					}
					echo "\n\nTransferring to F21 T10 PAROL Done....";

					echo "\n\nTransferring to F21 T10 PARDON Started....";

					$query = $this->db->query("SELECT * FROM F21T10_PARDON WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}

					
					$query = $this->db->query("SELECT *, disposed_decision as `submitted_decision`,disposed_date as `submitted_date` FROM F21T9_PARDON WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
						}
					}

					$query = $this->db->query("SELECT * FROM F21T11_PARDON WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					$array2 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array2, $value);
							}
							
						}
					}
					#var_dump($array2);
					$result = $this->check_diff_multi($array1, $array2);
					#var_dump($result);
					foreach($result as $key => $value){
						$this->db->reconnect();
						$query_check = $this->db->query("SELECT docket_no FROM F21T10_PARDON WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."' and status = '1'");

						
						if($query_check){
							if($query_check->num_rows() > 0){
								echo "\n".$value['docket_no']." ALREADY EXISTS...";
							}else{
								//INSERT
								echo "\nINSERTING ".$value['docket_no']."...";
								$this->db->reconnect();
								$sql = "INSERT INTO F21T10_PARDON SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', probationer = '".$value['probationer']."', submitted_decision = '".$value['submitted_decision'] ."' ,submitted_date = '".$value['submitted_date'] ."' , supervising_officer='".$value['supervising_officer']."', status=1,source=2,created_by=0";
								// echo $sql;
								$query_insert = $this->db->query($sql);
								$this->releaseDb();


							}
						}
					}
					echo "\n\nTransferring to F21 T10 PARDON Done....";


					echo "\n\nTransferring to F21 T12 PAROL Started....";

					$query = $this->db->query("SELECT * FROM F21T12_PAROL WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}


					$query = $this->db->query("SELECT * FROM F21T13_PAROL WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					$array2 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array2, $value);
							}
							
						}
					}
					#var_dump($array2);
					$result = $this->check_diff_multi($array1, $array2);
					#var_dump($result);
					foreach($result as $key => $value){
						$this->db->reconnect();
						$query_check = $this->db->query("SELECT docket_no FROM F21T12_PAROL WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."' and status = '1'");

						
						if($query_check){
							if($query_check->num_rows() > 0){
								echo "\n".$value['docket_no']." ALREADY EXISTS...";
							}else{
								//INSERT
								echo "\nINSERTING ".$value['docket_no']."...";
								$this->db->reconnect();
								$sql = "INSERT INTO F21T12_PAROL SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', probationer = '".$value['probationer']."', submitted_decision = '".$value['submitted_decision'] ."' ,submitted_date = '".$value['submitted_date'] ."' , supervising_officer='".$value['supervising_officer']."', status=1,source=2,created_by=0";
								// echo $sql;
								$query_insert = $this->db->query($sql);
								$this->releaseDb();


							}
						}
					}
					echo "\n\nTransferring to F21 T12 PAROL Done....";


					echo "\n\nTransferring to F21 T12 PARDON Started....";

					$query = $this->db->query("SELECT * FROM F21T12_PARDON WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}


					$query = $this->db->query("SELECT * FROM F21T13_PARDON WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					$array2 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array2, $value);
							}
							
						}
					}
					#var_dump($array2);
					$result = $this->check_diff_multi($array1, $array2);
					#var_dump($result);
					foreach($result as $key => $value){
						$this->db->reconnect();
						$query_check = $this->db->query("SELECT docket_no FROM F21T12_PARDON WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."' and status = '1'");

						
						if($query_check){
							if($query_check->num_rows() > 0){
								echo "\n".$value['docket_no']." ALREADY EXISTS...";
							}else{
								//INSERT
								echo "\nINSERTING ".$value['docket_no']."...";
								$this->db->reconnect();
								$sql = "INSERT INTO F21T12_PARDON SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', probationer = '".$value['probationer']."', submitted_decision = '".$value['submitted_decision'] ."' ,submitted_date = '".$value['submitted_date'] ."' , supervising_officer='".$value['supervising_officer']."', status=1,source=2,created_by=0";
								// echo $sql;
								$query_insert = $this->db->query($sql);
								$this->releaseDb();


							}
						}
					}
					echo "\n\nTransferring to F21 T12 PARDON Done....";


					echo "\n\nTransferring to F21 T14 PAROL Started....";

					$query = $this->db->query("SELECT * FROM F21T14_PAROL WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							echo "\F21T14_PAROL\n";
							$data = $query->result_array();
							var_dump($data);
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}

					$query = $this->db->query("SELECT * FROM F21T15_RCV_PAROL WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					#$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							echo "\nF21T15_RCV_PAROL\n";
							$data = $query->result_array();
							var_dump($data);
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}


					$query = $this->db->query("SELECT * FROM F21T15_TERM_PAROL WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' and status = '1'");

					$array2 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array2, $value);
							}
							
						}
					}
					#var_dump($array2);
					$result = $this->check_diff_multi($array1, $array2);
					#var_dump($result);
					foreach($result as $key => $value){
						$this->db->reconnect();
						$query_check = $this->db->query("SELECT docket_no FROM F21T14_PAROL WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."' and status = 1");

						
						if($query_check){
							if($query_check->num_rows() > 0){
								echo "\n".$value['docket_no']." ALREADY EXISTS...";
							}else{
								//INSERT
								echo "\nINSERTING ".$value['docket_no']."...";
								$this->db->reconnect();
								// $sql = "INSERT INTO F21T14_PAROL SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', probationer = '".$value['probationer']."', referral_office = '".$value['referral_office'] ."' ,received_date = '".$value['received_date'] ."' , case_classification = '".$value['case_classification'] ."' , supervising_officer='".$value['supervising_officer']."', ". (isset($value['reasons']) ? "reasons='".$value['reasons']."" : "")."', status=1,source=2,created_by=0";

						$sql = "INSERT INTO F21T14_PAROL SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', probationer = '".$value['probationer']."', referral_office = '".$value['referral_office'] ."' ,received_date = '".$value['received_date'] ."' , case_classification = '".$value['case_classification'] ."' , supervising_officer='".$value['supervising_officer']."'";

						if (isset($value['reasons'])) {
						    $sql .= ", reasons = '".$value['reasons']."'";
						}

						$sql .= ", status = 1, source = 2, created_by = 0";
								// echo $sql;
								$query_insert = $this->db->query($sql);
								$this->releaseDb();


							}
						}
					}
					echo "\n\nTransferring to F21 T14 PAROL Done....";

					echo "\n\nTransferring to F21 T14 PARDON Started....";

					$query = $this->db->query("SELECT * FROM F21T14_PARDON WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' and status = '1'");

					$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}

					$query = $this->db->query("SELECT * FROM F21T15_RCV_PARDON WHERE field_office = '".$field_office."' and Y_M = '".$Y_M."' and status = '1'");

					#$array1 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array1, $value);
							}
							
						}
					}


					$query = $this->db->query("SELECT * FROM F21T15_TERM_PARDON WHERE field_office = '".$field_office."' and status = '1' and Y_M = '".$Y_M."'");

					$array2 = array();
					if($query){
						if($query->num_rows() > 0){
							$data = $query->result_array();
							foreach ($data as $key => $value) {
								array_push($array2, $value);
							}
							
						}
					}
					#var_dump($array2);
					$result = $this->check_diff_multi($array1, $array2);
					#var_dump($result);
					foreach($result as $key => $value){
						$this->db->reconnect();
						$query_check = $this->db->query("SELECT docket_no FROM F21T14_PARDON WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."' and status = 1");

						
						if($query_check){
							if($query_check->num_rows() > 0){
								echo "\n".$value['docket_no']." ALREADY EXISTS...";
							}else{
								//INSERT
								echo "\nINSERTING ".$value['docket_no']."...";
								$this->db->reconnect();
								$sql = "INSERT INTO F21T14_PARDON SET field_office = '".$field_office."', Y_M = '".$date_transfer."', docket_no='".$value['docket_no']."', probationer = '".$value['probationer']."', referral_office = '".$value['referral_office'] ."' ,received_date = '".$value['received_date'] ."' , case_classification = '".$value['case_classification'] ."' , supervising_officer='".$value['supervising_officer']."', status=1,source=2,created_by=0";
								// echo $sql;
								$query_insert = $this->db->query($sql);
								$this->releaseDb();


							}
						}
					}
					echo "\n\nTransferring to F21 T14 PARDON Done....";

				}
			}
			
		}	
	



		public function check_database()
		{
		    
		    ini_set('display_errors', 'On');
		    
		    //  Load the database config file.
		    if(file_exists($file_path = APPPATH.'config/database.php'))
		    {
		        include($file_path);
		    }
		    
		    $config = $db[$active_group];
		    
		    //  Check database connection if using mysqli driver
		    if( $config['dbdriver'] === 'mysqli' )
		    {
		        $mysqli = new mysqli( $config['hostname'] , $config['username'] , $config['password'] , $config['database'] );
		        if( !$mysqli->connect_error )
		        {
		            $mysqli->close();
		            return true;
		        }
		        
		        $mysqli->close();
		    }
		    
		    return false;
		} 



		public function cleanUpByFO(){

			$field_office = $_GET['field'];
			echo "\n\nCleanup to F5 T10 Started....\n";
			$query = $this->db->query("SELECT * FROM F5T11 where field_office = '".$field_office."'");

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}
			foreach($array1 as $key => $value){
				$this->db->reconnect();

				//var_dump($array1);
				$Y_M = $value['Y_M'];
				$docket_no = $value['docket_no'];
				$field_office = $value['field_office'];

				$sql = "DELETE FROM F5T10 WHERE docket_no = '".$docket_no."' and Y_M > '".$Y_M."' and field_office = '".$field_office."'";

				echo $sql;
				$this->db->query($sql);
				echo "\n";

				/*$curr_date = strtotime(date($Y_M."-01"));
				#echo $curr_date;
				$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
				echo "\nDeleting date: ".$date_transfer."\n";*/

				//$query_check = $this->db->query("SELECT docket_no FROM F21T14_PARDON WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."' and status = 1");

				
			}


			echo "\n\n\Cleanup to F5 T3 Started....\n";
			$query = $this->db->query("SELECT * FROM F5T4 where field_office = '".$field_office."'");

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}
			foreach($array1 as $key => $value){
				$this->db->reconnect();

				//var_dump($array1);
				$Y_M = $value['Y_M'];
				$docket_no = $value['docket_no'];
				$field_office = $value['field_office'];

				$sql = "DELETE FROM F5T3 WHERE docket_no = '".$docket_no."' and Y_M > '".$Y_M."' and field_office = '".$field_office."'";

				echo $sql;
				$this->db->query($sql);
				echo "\n";
				/*$curr_date = strtotime(date($Y_M."-01"));
				#echo $curr_date;
				$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
				echo "\nDeleting date: ".$date_transfer."\n";*/

				//$query_check = $this->db->query("SELECT docket_no FROM F21T14_PARDON WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."' and status = 1");

				
			}


			echo "\n\n\Cleanup to F5 T1 Started....\n";
			$query = $this->db->query("SELECT * FROM F5T2_ACTED where field_office = '".$field_office."'");

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}
			foreach($array1 as $key => $value){
				$this->db->reconnect();

				//var_dump($array1);
				$Y_M = $value['Y_M'];
				$docket_no = $value['docket_no'];
				$field_office = $value['field_office'];

				$sql = "DELETE FROM F5T1 WHERE docket_no = '".$docket_no."' and Y_M > '".$Y_M."' and field_office = '".$field_office."'";

				echo $sql;
				$this->db->query($sql);
				echo "\n";

				
			}


		}



		public function cleanUpDuplicates(){
			$payload = (object)array("USER_LEVEL_ID"=>0,"FIELD_OFFICE"=>0);
			$fieldOffice = json_decode($this->Pis_model->getAllFieldOffices($payload));
			$datenow = date("Y-m-d H:i:s");
			#var_dump($fieldOffice);
			if($fieldOffice->status == "SUCCESS"){
				foreach($fieldOffice->payload as $keyFO => $valFO){
					$field_office = $valFO->NAME;
					$Y_M = $_GET['date'];

					$sql = "DELETE FROM F5T1 
							 WHERE id NOT IN (SELECT * 
	                    FROM (SELECT MIN(n1.id)
	                            FROM F5T1 n1
	                        	WHERE n1.Y_M = '".$Y_M."' and n1.field_office = '".$field_office."'
	                        GROUP BY n1.docket_no, n1.field_office) x)
	                        AND Y_M = '".$Y_M."' and field_office = '".$field_office."'";
	                echo $sql."\n";
	                $this->db->reconnect();
					$query = $this->db->query($sql);

				}
			}
		}

		public function cleanUp(){


			echo "\n\nCleanup to F5 T10 Started....\n";
			$query = $this->db->query("SELECT * FROM F5T11");

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}
			foreach($array1 as $key => $value){
				$this->db->reconnect();

				//var_dump($array1);
				$Y_M = $value['Y_M'];
				$docket_no = $value['docket_no'];
				$field_office = $value['field_office'];

				$sql = "DELETE FROM F5T10 WHERE docket_no = '".$docket_no."' and Y_M > '".$Y_M."' and field_office = '".$field_office."'";

				echo $sql;
				$this->db->query($sql);
				echo "\n";

				/*$curr_date = strtotime(date($Y_M."-01"));
				#echo $curr_date;
				$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
				echo "\nDeleting date: ".$date_transfer."\n";*/

				//$query_check = $this->db->query("SELECT docket_no FROM F21T14_PARDON WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."' and status = 1");
				
			}


			echo "\n\nCleanup to F5 T7 Started....\n";
			$query = $this->db->query("SELECT * FROM F5T9");

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}
			foreach($array1 as $key => $value){
				$this->db->reconnect();

				//var_dump($array1);
				$Y_M = $value['Y_M'];
				$docket_no = $value['docket_no'];
				$field_office = $value['field_office'];

				$sql = "DELETE FROM F5T7 WHERE docket_no = '".$docket_no."' and Y_M > '".$Y_M."' and field_office = '".$field_office."'";

				echo $sql;
				$this->db->query($sql);
				echo "\n";

				/*$curr_date = strtotime(date($Y_M."-01"));
				#echo $curr_date;
				$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
				echo "\nDeleting date: ".$date_transfer."\n";*/

				//$query_check = $this->db->query("SELECT docket_no FROM F21T14_PARDON WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."' and status = 1");
				
			}


			echo "\n\nCleanup to F5 T5 Started....\n";
			$query = $this->db->query("SELECT * FROM F5T6_CMPLTD");

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
				}
			}
			foreach($array1 as $key => $value){
				$this->db->reconnect();

				$Y_M = $value['Y_M'];
				$docket_no = $value['docket_no'];
				$field_office = $value['field_office'];

				$sql = "DELETE FROM F5T5 WHERE docket_no = '".$docket_no."' and Y_M > '".$Y_M."' and field_office = '".$field_office."'";

				echo $sql;
				$this->db->query($sql);
				echo "\n";
			}


			echo "\n\n\Cleanup to F5 T3 Started....\n";
			$query = $this->db->query("SELECT * FROM F5T4");

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}
			foreach($array1 as $key => $value){
				$this->db->reconnect();

				//var_dump($array1);
				$Y_M = $value['Y_M'];
				$docket_no = $value['docket_no'];
				$field_office = $value['field_office'];

				$sql = "DELETE FROM F5T3 WHERE docket_no = '".$docket_no."' and Y_M > '".$Y_M."' and field_office = '".$field_office."'";

				echo $sql;
				$this->db->query($sql);
				echo "\n";
				/*$curr_date = strtotime(date($Y_M."-01"));
				#echo $curr_date;
				$date_transfer = date("Y-m",strtotime("+1 month",$curr_date));
				echo "\nDeleting date: ".$date_transfer."\n";*/

				//$query_check = $this->db->query("SELECT docket_no FROM F21T14_PARDON WHERE field_office = '".$field_office."' and docket_no ='".$value['docket_no']."' and Y_M = '".$date_transfer."' and status = 1");

				
			}



			echo "\n\n\Cleanup to F5 T1 Started....\n";
			$query = $this->db->query("SELECT * FROM F5T2_ACTED");

			$array1 = array();
			if($query){
				if($query->num_rows() > 0){
					$data = $query->result_array();
					foreach ($data as $key => $value) {
						array_push($array1, $value);
					}
					
				}
			}
			foreach($array1 as $key => $value){
				$this->db->reconnect();

				//var_dump($array1);
				$Y_M = $value['Y_M'];
				$docket_no = $value['docket_no'];
				$field_office = $value['field_office'];

				$sql = "DELETE FROM F5T1 WHERE docket_no = '".$docket_no."' and Y_M > '".$Y_M."' and field_office = '".$field_office."'";

				echo $sql;
				$this->db->query($sql);
				echo "\n";

				
			}


		}








	}



?>