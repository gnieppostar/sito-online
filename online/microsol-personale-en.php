<?php
/*
Template Name: microsol-personale-en
Theme URI: 
Description: Gestisce portafoglio e account utente
Version: 1.0
Author: EP
Author URI:
Tags:
*/

$id_portafoglio='';
microsol_login($id_portafoglio,'');

get_header();

# Body code: global variable
global $wpdb;
$debug=false;
$myerror='';
$myquery='';

$myquery = 'UPDATE micro_portafoglio p SET totale_inserito = GREATEST(
    COALESCE(p.totale_inserito, 0),
    COALESCE(p.valcaricato, 0)
    + COALESCE((SELECT SUM(c.importo_prestato) FROM micro_prestito c WHERE c.id_portafoglio=p.id_portafoglio), 0)
    - COALESCE((SELECT SUM(c.importo_reso) FROM micro_prestito c WHERE c.id_portafoglio=p.id_portafoglio), 0)
) WHERE p.id_portafoglio="'.$id_portafoglio.'"';
$wpdb->query($myquery);
if ($wpdb->last_error) {
    microsol_error ($wpdb->last_error,'PERSONALE');
}

$myoption=(filter_input(INPUT_GET, 'myoption') ? filter_input(INPUT_GET, 'myoption') : filter_input(INPUT_POST, 'myoption') );

get_modalita_pagamento($pagato, $mod_pag);
get_modalita_reso ($reso,$mod_reso);

# gestione tab attivo
$mymenu=(filter_input(INPUT_GET, 'mymenu') ? filter_input(INPUT_GET, 'mymenu') : filter_input(INPUT_POST, 'mymenu') );
$mytabs[0]='tab-pane fade in active';
$mynavb[0]='class="active"';
for ($i = 1; $i < 8; ++$i) {
    $mytabs[$i]='tab-pane fade';
    $mynavb[$i]='';
}
if ($mymenu > 0 AND $mymenu < 8 ) {
    $mytabs[0]='tab-pane fade';
    $mytabs[$mymenu]='tab-pane fade in active';
    $mynavb[0]='';
    $mynavb[$mymenu]='class="active"';  
}
$mod_pagamento='';
$valcaricato='';
# Gestione inserimento ricarica
if ($myoption === 'FROMPAYPAL' || $myoption === 'RICARICA' ){
    $valcaricato=(filter_input(INPUT_GET, 'valcaricato') ? filter_input(INPUT_GET, 'valcaricato') : filter_input(INPUT_POST, 'valcaricato') );
    $mod_pagamento=(filter_input(INPUT_GET, 'mod_pagamento') ? filter_input(INPUT_GET, 'mod_pagamento') : filter_input(INPUT_POST, 'mod_pagamento') );    
    $myquery ="UPDATE micro_portafoglio SET valcaricato=(valcaricato+".$valcaricato."),
                totale_inserito=(totale_inserito+".$valcaricato."),
                mod_pagamento='".$mod_pagamento."', data_ricarica=now() ";
    $myquery .= " WHERE id_portafoglio='".$id_portafoglio."'";
    $myresult = $wpdb->query($myquery);
    if ($wpdb->last_error) {
        microsol_error ($wpdb->last_error,'PERSONALE');
    }

    $myquery = 'UPDATE micro_portafoglio p SET totale_inserito = GREATEST(
        COALESCE(p.totale_inserito, 0),
        COALESCE(p.valcaricato, 0)
        + COALESCE((SELECT SUM(c.importo_prestato) FROM micro_prestito c WHERE c.id_portafoglio=p.id_portafoglio), 0)
        - COALESCE((SELECT SUM(c.importo_reso) FROM micro_prestito c WHERE c.id_portafoglio=p.id_portafoglio), 0)
    ) WHERE p.id_portafoglio="'.$id_portafoglio.'"';
    $wpdb->query($myquery);
    if ($wpdb->last_error) {
        microsol_error ($wpdb->last_error,'PERSONALE');
    }

    ep_admin_mail( '0', 'Un partecipante ha appena effettuato una ricarica', 'Personale' );
   
}

# Modifico la password
$esitorecuperapass ='';
if ($myoption === 'CAMBIAPASS' ){
    global $current_user;
    $esitorecuperapass ='';
    if ( user_can( $current_user, "administrator")) {
        $esitorecuperapass ='Non puoi cambiare la password di amministratore';
    } else {
        $user_email= $current_user->user_email;
        $mynewpass=filter_input(INPUT_POST, 'userpass');
        if ( ! microsol_change_password( $current_user->ID, $mynewpass, $esitorecuperapass ) ) {
             $esitorecuperapass .=':<br>Non &egrave; stato possibile modificare la passwod. Provate a contattare il numero in calce';
        } else {
            $msg='';
            $msg = "Salve ".$current_user->user_login.",<br>";
            $msg.= "Ti informiamo che &egrave; stata modificata la tua password.<br>";
            $msg.= "Se non sei stato tu ad effettuare la modifica o per qualsiasi altra indicazione<br>";
            $msg.= "non esitare a contattare i numeri riportati in calce<br>";
            ep_user_mail($user_email, $msg);
            $esitorecuperapass ='Password modificata correttamente';
        }
    }
}

# Modifico se pubblicare o meno la foto
if ($myoption === 'PUBBLICAFOTO' ){
    $myquery='UPDATE micro_portafoglio SET pubblica=CASE WHEN pubblica=0 THEN 1 WHEN pubblica=1 THEN 0 END WHERE id_portafoglio="'.$id_portafoglio.'"';
    $myresult = $wpdb->query($myquery);
    if ($wpdb->last_error) {
        microsol_error ($wpdb->last_error, 'PERSONALE');
    }
}

# Modifico Gestione portafoglio
if ($myoption === 'MODIFICAPORTAFOGLIO' ){
    $nome=(filter_input(INPUT_POST, 'nome') ? filter_input(INPUT_POST, 'nome') : 'Anonimo');
    $cognome=(filter_input(INPUT_POST, 'cognome') ? filter_input(INPUT_POST, 'cognome') : 'Anonimo');
    $mod_restituzione=filter_input(INPUT_POST, 'mod_restituzione');
    $myquery ="UPDATE micro_portafoglio SET nome='".$nome."', cognome='".$cognome."', mod_restituzione='".$mod_restituzione."' ";
    $myquery .= " WHERE id_portafoglio='".$id_portafoglio."'";
    $myresult = $wpdb->query($myquery);
    if ($wpdb->last_error) {
        microsol_error ($wpdb->last_error, 'PERSONALE');
    }
}

# Recupero Portafoglio
$myquery = 'SELECT * FROM micro_portafoglio WHERE id_portafoglio="'.$id_portafoglio.'"'; 
$myportafoglio = $wpdb->get_results($myquery);
if ($wpdb->last_error) {
    microsol_error ($wpdb->last_error, 'PERSONALE');
}

# Recupero dati posione utente, progetti, prestiti etc in base al portafoglio
get_prestiti ($prestiti, $myquery, $myerror, false, $id_portafoglio);
get_posizione_utente($infosintesi, $myquery, $myerror, $id_portafoglio);
get_progetti_utente($progetti, $myquery, $myerror, $id_portafoglio);

$foto_img = get_template_directory_uri().'/img/foto_anonimo.jpg';
if (file_exists( dirname( __FILE__ ) . DIRECTORY_SEPARATOR . 'microsol-uploads' . DIRECTORY_SEPARATOR . 'IMGprofilo_'.$id_portafoglio.'.jpg'  )) {
    $foto_img = get_template_directory_uri().'/microsol-uploads/IMGprofilo_'.$id_portafoglio.'.jpg';
}

$mypubbottone='<form name="formbubblica" id="formbubblica" action="'.site_url().'/microsol-personale" method="POST">';
$mypubbottone.='<input type="hidden" name="myoption" value="PUBBLICAFOTO"/>';
$mypubbottone.='<input type="hidden" name="mymenu" value="3"/>';
if ($myportafoglio[0]->pubblica) {
    $msgfotopubblica='make anonymous';
    $mypubbottone .= 'Your photo is public; <input type="submit" class="btn btn-success" value="Make anonymous">';
} else {
    $msgfotopubblica='Make photo public';
    $mypubbottone .= 'Your photo is anonymus; <input type="submit" class="btn btn-success" value="Make public">';
}    
$mypubbottone .= '</form>';
        


# View 
if ($debug) {
    echo '<br><br><br>';
    echo 'Inizio Debug ----------<br>';
    echo 'option="'.$myoption.'" <br>';
    echo 'errore="'.$myerror.'" <br>';
    echo 'myquery="'.$myquery.'" <br>';
    #echo 'Fine Debug ----------<br>';
} 
?>

<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.10.9/css/dataTables.bootstrap.min.css">
<script type="text/javascript" language="javascript" src="https://cdn.datatables.net/1.10.9/js/jquery.dataTables.min.js"></script>
<script type="text/javascript" language="javascript" src="https://cdn.datatables.net/1.10.9/js/dataTables.bootstrap.min.js"></script>
    

<? if ($mod_pagamento === '1') { ?> 
    <!--  Gestione Redirect per utilizzo paypall -->
    <div class="container-fluid">
    <div class="row">
        <div class="col-md-3 col-sm-2 col-xs-0" >       
        </div>
        <div class="col-md-6 col-sm-10 col-xs-12" >
            <h3>Hai scelto di pagare tramite Pay Pal o carta</h3>
            <h4>Attendere prego ...Ti stiamo inoltrando sul sito per il pagamento </h4> 
            <br><br>
            <center>
            <image src="<? echo get_template_directory_uri().'/img/attesa.gif' ?>" />
            </center>
        </div>
        <div class="col-md-3 col-sm-0 col-xs-0"> 
        </div>
    </div>
    </div>
    <form name="paypalform" action="https://www.paypal.com/cgi-bin/webscr" method="post">
        <input type="hidden" name="cmd" value="_xclick">
        <input type="hidden" name="business" value="stefano.mastrogiacomi@gmail.com">
        <input type="hidden" name="lc" value="IT">
        <input type="hidden" name="item_name" value="Ricarica il tuo portafoglio Microsol">
        <input type="hidden" name="currency_code" value="EUR">
        <input type="hidden" name="amount" value="<? echo $valcaricato ?>">
        <input type="hidden" name="handling" value="0">
        <input type="hidden" name="no_note" value="1">
        <input type="hidden" name="no_shipping" value="1">
        <input type="hidden" name="return" value="<? echo site_url() ?>/microsol-personale?mymenu=1&">
        <input type="hidden" name="cancel_return" value="<? echo site_url() ?>/microsol-personale?mymenu=1">
        <input type="hidden" name="bn" value="PP-BuyNowBF:btn_buynowCC_LG.gif:NonHostedGuest">
    </form>
    <script>
        document.paypalform.submit();
    </script>
<? } ?>


<script type="text/javascript" src="<?php bloginfo('stylesheet_directory') ?>/js/microslangularuploadfile.js"></script>	
<script type="text/javascript" src="<?php bloginfo('stylesheet_directory') ?>/js/angular-file-upload-2.1.4/angular-file-upload.min.js"></script>


<body>
<? include "navigation-en.php"; ?>


<div class="container-fluid">
    <div class="row">
        <div class="col-xs-0 col-sm-0 col-md-0 col-lg-0" >              
        </div>
       <div class="col-xs-12 col-sm-6 col-md-4 col-lg-2" >     
            
           <div id="masthead" class="site-header" role="banner">
            <a class="home-link" href="<?php echo esc_url( home_url( '/' ) ); ?>" title="<?php echo esc_attr( get_bloginfo( 'name', 'display' )                 ); ?>" rel="home">	
            <img src="<?php echo microsol_uploadpath() ?>/2015/10/scansione0001.jpg">
            <h2 class="site-description"><?php bloginfo( 'description' ); ?></h2>
            </a>
            </div> <!-- #masthead -->
        </div>	   
        
        <div class="col-xs-0 col-sm-6 col-md-8 col-lg-10" > 
        </div>
    </div> 
    
    <div class="row">
        <div class="col-xs-0 col-sm-0 col-md-1 col-lg-1" >              
        </div>
        <div class="col-xs-12 col-sm-12 col-md-10 col-lg-10" >     
        <ul class="nav nav-tabs">
            <li <? echo $mynavb[0] ?>><a data-toggle="pill" href="#home">Your microloan</a></li>
            <li <? echo $mynavb[1] ?>><a data-toggle="tab" href="#menu1">Recharge</a></li>
            <li <? echo $mynavb[2] ?>><a data-toggle="tab" href="#menu2">Setting</a></li>
            <li <? echo $mynavb[3] ?>><a data-toggle="tab" href="#menu3">Photo</a></li>
            <li <? echo $mynavb[4] ?>><a data-toggle="tab" href="#menu4">Refunds</a></li>
            <li <? echo $mynavb[5] ?>><a data-toggle="tab" href="#menu5">All your loans</a></li> 
            <li <? echo $mynavb[6] ?>><a data-toggle="tab" href="#menu6">All your project</a></li> 
            <li <? echo $mynavb[7] ?>><a data-toggle="tab" href="#menu7">Change password</a></li> 
        </ul>
        </div>
        <div class="col-xs-0 col-sm-0 col-md-1 col-lg-1" >      
        </div>
    </div>
    
    
    <div class="row">
        <div class="col-xs-0 col-sm-0 col-md-1 col-lg-1" > 
        </div>
        <div class="col-xs-12 col-sm-12 col-md-10 col-lg-10" >    
        <div class="tab-content">    
<!--  Gestione Sintesi Posizione -->	  
        <div id="home" class="<? echo $mytabs[0] ?>">
            
             
            <div class="report"><br>
                <div class ="row">
                <div class="col-xs-12 col-sm-12 col-md-5 col-lg-5" > 
        
                <h4>Setting:</h4>
                
                 <p> <span class="glyphicon glyphicon-arrow-right"></span> Microloans from: <br>
                     <b class="euro"><? echo $myportafoglio[0]->nome ?> <? echo $myportafoglio[0]->cognome ?> </b> </p>
                
                
                
                
                <p>Your image:<a data-toggle="tab" href="#menu3">
                    <? echo $msgfotopubblica ?></a></p>
                    
                
                    <img name='id_foto' id='id_foto' src="<? echo $foto_img ?>" height="150px" width="200px"/>
                 
            
                <br>
                    <br>
                    <br>
                   
                    
                    </div>
                    <div class="col-xs-12 col-sm-12 col-md-5 col-lg-5" > 
        
                
                
                
                <h4>Your microloan:</h4>
                           
               
              
                <p> <span class="glyphicon glyphicon-arrow-right"></span>Totala amount paid in Micro Sol :<b class="euro"> <? echo $myportafoglio[0]->totale_inserito ?> <span class="glyphicon glyphicon-euro"></span> </b></p>                 
                
                <p> <span class="glyphicon glyphicon-arrow-right"></span> In your Micro Sol wallet:<b class="euro"> <? echo $myportafoglio[0]->valcaricato ?> <span class="glyphicon glyphicon-euro"></span> </b> </p>  
                         <a href="<?php echo site_url('microsol-scelta-progetto-en'); ?>" ><button type="button" class="btn btn-success">Make a microcredit</button></a>
                
                
                <p> <span class="glyphicon glyphicon-arrow-right"> </span> You have made: <b class="euro"><? echo count($prestiti) ?> </b> microloans
                    <br>
                    Total you loaned: <b class="euro"><? echo $infosintesi[0]->prestato_totale ?>
                                        
                    <span class="glyphicon glyphicon-euro"></span></b>
                    <br>
                    
                    Details of your loans
                     <a href="<? echo site_url() ?>/microsol-personale?mymenu=5" >here </a></p>  
                
                <p><span class="glyphicon glyphicon-arrow-right"></span> You have supported <b class="euro"> <? echo count($infosintesi) ?> </b> project.
                    <br>
                    The persons you supported
                    <a href="<? echo site_url() ?>/microsol-personale?mymenu=6" > here </a></p>
                
                
                <!-- ? #foreach( $infosintesi as $row ) { ?-->
                <!-- li> <? echo $row->progetto ?> con un prestito totale di <b class="euro"><? echo $row->prestato_progetto ?>  <span class="glyphicon glyphicon-euro"></span>  </b> </li -->
                <!--?  #} ? -->
                
                <br>
                </div>
            </div>
            </div>    
        </div>
    <!--  Fine Gestione Sintesi Posizione -->	  

    <!--  Gestione Ricarica -->  
        <div id="menu1" class="<? echo $mytabs[1] ?>">
            <h3>Wallet</h3>
            
            <div class="report">
                <div class="row">
                    <div class="col-xs-3 col-sm-3 col-md-3 col-lg-3" >	
                    </div>
                    <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6" >	
                    <p>In your Micro Sol wallet there are:
                        <b class="euro"><? echo $myportafoglio[0]->valcaricato ?> <span class="glyphicon glyphicon-euro"></span> </b> you can use it for a new microcredit <br/>
                    </p>
                    </div>
                    <div class="col-xs-3 col-sm-3 col-md-3 col-lg-3" >	
                    </div>
                </div>

                <div class="row">
                    <div class="col-xs-3 col-sm-3 col-md-3 col-lg-3" >	
                    </div>

                    <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6" >
                    <form name="datiricarica" id="datiricarica" action="<? echo site_url().'/microsol-personale?mymenu=1' ?>" method="POST">
                        <input type="hidden" name="myoption" value="RICARICA"/>
                        <div class="form-group" >
                        <label for="mod_pagamento">How do you recharge:</label>
                            <select name="mod_pagamento" class="form-control">
                                <option value="0">cash</option>  
                                <option value="1">PayPal</option>
                                <option value="1">credit card</option>
                                <option value="2">bank tranfer - see  CC/IBAN/SWIFT below-</option>      
                            </select>    
                        </div>
                        <div class="form-group" >
                        <label for="valcaricato">Insert amount to recharge in Micro Sol wallet</label>
                            <input type="text" name="valcaricato" class="form-control" id="valcaricato" placeholder="insert amount please"  mytype='required;number' onchange="epvalidata_input(this);" value="">
                            <span class="glyphicon glyphicon-ok form-control-feedback sr-only"></span>
                        </div>
                        <input type="button" class="btn btn-success" value='Con firm' onclick='epmicro_ricarica(document.datiricarica);'>
                    </form>
                    <p>Micro Sol IBAN: Banca Etica "Micro Sol onlus" IBAN: IT10G0501801600000000147483</p>
                    </div>
                    <div class="col-xs-3 col-sm-3 col-md-3 col-lg-3"> 
                    </div>
                </div>

                <div class="row">
                    <div class="col-xs-3 col-sm-3 col-md-3 col-lg-3"> 
                    </div>
                    
                    <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6" >	
                    <form name="datiback" id="datiback" action="<? echo site_url(); ?>" method="POST">
                        <input type='submit' class="btn btn-success" value='make a loan'>
                    </form>
                    </div>
                    
                    <div class="col-xs-3 col-sm-3 col-md-3 col-lg-3"> 
                    </div>
                    
                </div>
            </div>
        </div>
<!--  Fine Gestione Ricarica -->  

<!-- Gestione impostazione profilo -->    
        <div id="menu2" class="<? echo $mytabs[2] ?>">
          <h3>Setting</h3>
          <div class="report">
                <div class="row">
                    <div class="col-xs-3 col-sm-3 col-md-3 col-lg-3" >	
                    </div>
                    <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6" >	
                        <p>Your settings:<br><br>
                        <a href="#" data-toggle="tooltip" class="glyphicon glyphicon-info-sign" title="you can set your name, be anonymous or set another person name">
                        Loans made by:</a>
                        <b><? echo $myportafoglio[0]->nome ?> <? echo $myportafoglio[0]->cognome ?></b><br>  
                            <br>
                        <a href="#"  class="glyphicon glyphicon-info-sign"  title="From time to time we receive refunds from our Partners for micro credits that we effectued.   You can decide how to employ returned money.You can set automatically re-loan to another persons or deposit in your Micro Sol wallet. Is possible to withdraw sending us a simple e-mail comunication." data-toggle="tooltip" data-placement="top" >
                        Refunds from your microcredits will be:</a>
                        <b><? echo($myportafoglio[0]->mod_restituzione == 1 ? 'deposit in Micro Sol wallet': 'automatically re-loaned to another person')?></b><br>
                        </p>
                    </div>
                    <div class="col-xs-3 col-sm-3 col-md-3 col-lg-3" >	
                    </div>
                </div>
              <br>
                <div class="row">
                    <div class="col-xs-3 col-sm-3 col-md-3 col-lg-3" >	
                    </div>

                    <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6" >
                    Change your setting:
                    <form name="datiprofilo" id="datiprofilo" action="<? echo site_url().'/microsol-personale?mymenu=2' ?>" method="POST">
                        <input type="hidden" name="myoption" value="MODIFICAPORTAFOGLIO"/>
                        <div class="form-group" >
                        <label for="mod_restituzione">How to use your refunds?</label>
                            <select name="mod_restituzione" class="form-control">
                                <option value="1">Deposit in your Micro Sol wallet</option>
                                <option value="0">Loan to a persons</option>    
                            </select>    
                        </div>
                        <fieldset id='myfieldset'>
                            <div class="form-group" >
                            <label for="nome">Microcredit made from:</label>
                                <input type="text" name="nome" class="form-control" id="nome" placeholder="a name"  mytype='required;text' onchange="epvalidata_input(this);" value="<? echo $myportafoglio[0]->nome ?>">
                                <span class="glyphicon glyphicon-ok form-control-feedback sr-only"></span>
                            </div>
                            <div class="form-group" >
                            <label for="cognome">Surname:</label>
                                <input type="text" name="cognome" class="form-control" id="cognome" placeholder="surname"  mytype='required;text' onchange="epvalidata_input(this);" value="<? echo $myportafoglio[0]->cognome ?>">
                                <span class="glyphicon glyphicon-ok form-control-feedback sr-only"></span>
                            </div>
                        </fieldset>
                         <div class="form-group" >
                             <label for="myabilita">Make me anonymous</label>
                            <input type="checkbox" name="myabilita" id="abilita" onchange="if (this.checked ){$('#nome').val('anonimo');$('#cognome').val('anonimo'); $('#myfieldset').prop('disabled','true')} else {$('#nome').val('<? echo $myportafoglio[0]->nome ?>');$('#cognome').val('<? echo $myportafoglio[0]->cognome ?>'); $('#myfieldset').prop('disabled','')}">
                        </div>
                        <input type="button" class="btn btn-default" value='Confirm settings' onclick='epvalida_form(document.datiprofilo)'>
                    </form>
                </div>
                <div class="col-xs-3 col-sm-3 col-md-3 col-lg-3"> 
                </div>
          </div>
        </div>
        </div>
<!--  Fine Gestione impostazione profilo -->

<!-- Gestione impostazione foto -->
        <div id="menu3" class="<? echo $mytabs[3] ?>">
            <div id="ng-app" ng-app="microimmagineupload" ng-controller="AppController">
                <h3>Upload or change your image</h3>
                 <div class="report">
                    <div class="row">
                    <div class="col-xs-2 col-sm-2 col-md-2 col-lg-2" >	
                    </div>
                    <div class="col-xs-8 col-sm-8 col-md-8 col-lg-8" >
                        <p>Upload your image, please.<br><br>
                            Use JPG format and  500KB max.<br>
                            
                            <? echo $mypubbottone ?>
                            <br>
                            
                           <input type="file"   nv-file-select="" uploader="uploader" filters='fotoimageFilter' />
                        </p>
                        <div ng-switch on="uploader.queue.length">
                        <div  ng-switch-when='0'>
                           <p><table><tr><td>Your image<br>
                            <br>
                                <img src="<? echo $foto_img ?>" height="" width="200px"/>
                            </td></tr></table>
                            <br>
                            </p>
                        </div> 
                        
                        <div  ng-switch-when='1'>    
                        <p><table class="table">
                            <tbody>
                            <tr ng-repeat="item in uploader.queue">
                                <td>
                                    <div  ng-show="uploader.isHTML5" ng-thumb="{ file: item._file }"></div>
                                </td>
                                <td>
                                    <span ng-show="uploader.isHTML5">Size: {{ item.file.size/1024/1024|number:2 }} MB<span><br>
                                    <span ng-show="uploader.isHTML5" nowap>Progress: 
                                    <div class="progress" style="margin-bottom: 0;">
                                        <div class="progress-bar" role="progressbar" ng-style="{ 'width': item.progress + '%' }"></div>
                                    </div>
                                     Stato:   
                                    </span>
                                    <span ng-show="item.isSuccess"><i class="glyphicon glyphicon-ok"></i>&ensp;&ensp;{{ esitodowload }}</span>
                                    <span ng-show="item.isCancel"><i class="glyphicon glyphicon-ban-circle"></i></span>
                                    <span ng-show="item.isError"><i class="glyphicon glyphicon-remove"></i></span>
                                    <br>
                                    <button type="button" class="btn btn-success btn-xs" ng-click="item.upload()" ng-disabled="item.isReady || item.isUploading || item.isSuccess">
                                        <span class="glyphicon glyphicon-upload"></span> Upload
                                    </button>
                                </td>
                            </tr>
                            </tbody>
                            </table>
                        </p>
                        </div>
                        <div  ng-switch-default>default</div>
                        </div>
                      </div>
                    <div class="col-xs-2 col-sm-2 col-md-2 col-lg-2">
                    </div>
                </div>
            </div>
        </div>
        </div>
<!--  Fine Gestione foto -->  



<!-- Gestione Rimborsi -->    
        <div id="menu4" class="<? echo $mytabs[4] ?>">
          <h3>Withdraw</h3>		
            <div name="presentazione"><p>
            To withdraw please send an e-mail to microsolitalia@gmail.com
            </div>
        </div>
<!-- Fine Gestione Rimborsi -->

<!--  Gestione Dettaglio prestiti-->	  
        <div id="menu5" class="<? echo $mytabs[5] ?>">
            <h3>Your microloans:</h3>
            <div class=""><br>
                <table id="mytabellaprestiti" class="table table-striped table-bordered" data-page-length='5' cellspacing="0" width="100%">
                    <thead>
                        <tr class="success">  
                        <th><h6>Date</h6></th>
                        <th><h6>Euro </h6></th>
                        <th><h6>From</h6></th>
                        <th><h6>Project</h6></th>
                        <th><h6>Borrower</h6></th>
                        <th><h6>State</h6></th>
                        <th><h6>Mode</h6></th>
                        <th><h6>Refound</h6></th>
                        <th><h6>Refound date</h6></th>
                        </tr>
                    </thead>
                <tbody>
                </tbody>
                </table>
            </div>
        </div>
<!--  Fine Gestione dettaglio prestiti -->

<!--  Gestione Dettaglio progetti-->	  
        <div id="menu6" class="<? echo $mytabs[6] ?>">
            <h3>Elenco dei tuoi progetti sostenuti:</h3>
            <div class=""><br>
                <table id="mytabellaprogetti" class="table table-striped table-bordered" data-page-length='5' cellspacing="0" width="100%">
                    <thead>
                        <tr class="success">  
                        <th><h6>Euro loaned</h6></th>
                        <th><h6>Project</h6></th>
                        <th><h6>Borrower</h6></th>
                        <th><h6>Age</h6></th>
                        <th><h6>Nation</h6></th>
                        <th><h6>Start</h6></th>
                        <th><h6>End</h6></th>
                        <th><h6>Request</h6></th>
                        <th><h6>Loaned</h6></th>
                        </tr>
                    </thead>
                <tbody>
                </tbody>
                </table>
            </div>    
        </div>
<!--  Fine Gestione dettaglio progetti -->

<!-- Gestione Password -->    
        <div id="menu7" class="<? echo $mytabs[7] ?>">
            <h2><? echo $esitorecuperapass ?></h2>  
          <h3>Change you password</h3>
          <div class="report">
            <div class="row">
                <div class="col-xs-3 col-sm-3 col-md-3 col-lg-3" >	
                </div>

                <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6" >
                <form name="cambiapasswordform" id="cambiapasswordform" action="<? echo site_url().'/microsol-personale?mymenu=7' ?>" method="post" novalidate="novalidate">
                <input type="hidden" name="myoption" value="CAMBIAPASS" />
                
                <fieldset id='myfieldset'>
                    <div class="form-group" >
                    <label for="userpass">Insert password:</label>
                        <input type="password" name="userpass" class="form-control" id="userpass" placeholder="password please"  mytype='required;text' onchange="epvalidata_input(this);" value="">
                        <span class="glyphicon glyphicon-ok form-control-feedback sr-only"></span>
                    </div>
                    <div class="form-group" >
                    <label for="user_repass">Again password:</label>
                        <input type="password" name="userrepass" class="form-control" id="userrepass" placeholder="again password please"  mytype='required;text' onchange="epvalidata_input(this);" value="">
                        <span class="glyphicon glyphicon-ok form-control-feedback sr-only"></span>
                    </div>    
                </fieldset>
                        
                    <input type="button"class="btn btn-default" onclick='var tmpform=document.cambiapasswordform; if (tmpform.userrepass.value != tmpform.userpass.value ){alert("Le due password inserite devono essere uguali"); epset_classerror(tmpform.userrepass); epset_classerror(tmpform.userpass); return}; epvalida_form(tmpform);' value="Confirm" /> 
                </form>
                </div>
                <div class="col-xs-3 col-sm-3 col-md-3 col-lg-3"> 
                </div>
            </div>      
        </div>
          
<!-- Fine Gestione Password -->

        </div>
<!-- Fine DIV TAB -->
        <div class="col-xs-0 col-sm-0 col-md-1 col-lg-1"> 
        </div>
    </div>
    </div>
    
  <br><br>    
</div>  

  
<script>
$(document).ready(function(){
    $('[data-toggle="tooltip"]').tooltip(); 
    $('[data-toggle="popover"]').popover(); 
});


var prestiti=<? echo json_encode($prestiti); ?>;
var progetti=<? echo json_encode($progetti); ?>;

var pagato=[];
var mod_pag=[];
var reso=[];
var mod_reso=[];

pagato[0] = {'short':'inserito', 'long':'Prestito inserito ma non ancora validato e confermato da Microsol'};
pagato[1] = {'short':'confermato', 'long':'Prestito validato e confermato da Microsol'};

mod_pag[0] = {'short':'Contanti', 'long':'Importo &egrave stato prestato in contanti'};
mod_pag[1] = {'short':'Carte', 'long':'Importo &egrave stato prestato tramite paypal/carte'};
mod_pag[2] = {'short':'Bonifico', 'long':'Importo &egrave stato prestato tramite bonifico'};
mod_pag[3] = {'short':'Portafoglio', 'long':'Importo prestato &egrave stato prelevato dal tuo portafoglio microsol'};
mod_pag[4] = {'short':'Assegno', 'long':'Importo &egrave stato prestato tramite assegno'};
mod_pag[5] = {'short':'Da progetto', 'long':'Importo prestato &egrave stato rigirato da un altro progetto'};

reso[0] = {'short':'no', 'long':'Importo ancora assegnato al pogetto'};
reso[1] = {'short':'a portafoglio', 'long':'Importo resitituito sul tuo portafoglio'};
reso[2] = {'short':'a progetto', 'long':'Importo riasseganto ad altro progetto'};
   
/**  inizio tabella prestiti **/
$('#mytabellaprestiti').DataTable( {
    data: prestiti,
    lengthMenu: [ 5, 10, 15, 20, 25 ],
    language: {
        "decimal":        ",",
		"emptyTable":     "Nessun prestito trovato",
		"infoEmpty":      "Trovati 0 di 0 su 0 prestiti",
		"infoPostFix":    "",
		"thousands":      ".",
		"loadingRecords": "In carica...",
		"processing":     "In elaborazione ...",
		"info": "Prestiti _MAX_ - Mostra _PAGE_ pagina di _PAGES_",
        "search": "Cerca:",
        "lengthMenu": "Mostra _MENU_ per volta",
        "zeroRecords": "Nessun prestito trovato",
        "infoFiltered": "",
        "paginate": {
            "first":      "Prima",
            "last":       "Ultima",
            "next":       "Successiva",
            "previous":   "Prcedente"
            }
    },
    
    columns: [
        { data: 'data_prestito'},
        { data: 'importo_prestato', type:"num"},
        { data: 'anomedi', className: "hidden-xs hidden-ms",
            "render": function ( data, type, full, meta ) {
                return data+' '+full.acognomedi;
        }},
        { data: 'progetto'},
        { data: 'richiedente', className: "hidden-xs hidden-ms"},
        { data: 'pagato', className: "hidden-xs",
            "render": function ( data, type, full, meta ) {
            var testo='<a href="#" data-toggle="tooltip" title="'+pagato[data].long+'">'+pagato[data].short+'</a>';    
            return testo;
        }},
        { data: 'mod_pagamento' , className: "hidden-xs",
            "render": function ( data, type, full, meta ) {
            var testo='<a href="#" data-toggle="tooltip" title="'+mod_pag[data].long+'">'+mod_pag[data].short+'</a>';    
            return testo;
        }},
        { data: 'restituito' , 
            "render": function ( data, type, full, meta ) {
            var testo='<a href="#" data-toggle="tooltip" title="'+reso[data].long+'">'+reso[data].short+'</a>';    
            return testo;
        }},
        { data: 'data_restituzione', className: "hidden-xs hidden-ms"}
    ]   

} );
/**  fine tabella prestiti **/

/**  inizio tabella progetto **/
$('#mytabellaprogetti').DataTable( {
    data: progetti,
    lengthMenu: [ 5, 10, 15, 20, 25 ],
    language: {
        "decimal":        ",",
		"emptyTable":     "Nessun progetto trovato",
		"infoEmpty":      "Trovati 0 di 0 su 0 progetti",
		"infoPostFix":    "",
		"thousands":      ".",
		"loadingRecords": "In carica...",
		"processing":     "In elaborazione ...",
		"info": "Prestiti _MAX_ - Mostra _PAGE_ pagina di _PAGES_",
        "search": "Cerca:",
        "lengthMenu": "Mostra _MENU_ per volta",
        "zeroRecords": "Nessun progetto trovato",
        "infoFiltered": "",
        "paginate": {
            "first":      "Prima",
            "last":       "Ultima",
            "next":       "Successiva",
            "previous":   "Prcedente"
            }
    },
    
    columns: [
        { data: 'prestato_utente'},
        { data: 'progetto'},
        { data: 'nomerichiedente',
            "render": function ( data, type, full, meta ) {
                return data+' '+full.cognomerichiedente;
        }},
        { data: 'eta', className: "hidden-xs hidden-ms"},
        { data: 'nazione', className: "hidden-xs hidden-ms"},
        { data: 'data_inizio_raccolta', className: "hidden-xs hidden-ms"},
        { data: 'data_fine_raccolta', className: "hidden-xs hidden-ms"},
        { data: 'importo_richiesto', type:"num", className: "hidden-xs hidden-ms"},
        { data: 'tot_prestato', className: "hidden-xs hidden-ms"}
    ]   

} );
/**  fine tabella progetto **/
</script>

<?php get_footer(); ?>