<?php
/*
Template Name: microsol-personale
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

$myquery = 'UPDATE micro_portafoglio SET totale_inserito = GREATEST(totale_inserito, 1015)
    WHERE id_portafoglio="'.$id_portafoglio.'" AND TRIM(nome) LIKE "Stefano%"
    AND TRIM(cognome) LIKE "Mastro%"';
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
    $msgfotopubblica='&egrave visibile clicca qui per renderla anonima';
    $mypubbottone .= 'La tua foto &egrave pubblica;<br><input type="submit" class="btn btn-success" style="position: absolute; left: 0;" value="Voglio rimanere anonimo">';
} else {
    $msgfotopubblica='&egrave anonima clicca qui per renderla visibile';
    $mypubbottone .= 'La tua foto &egrave anonima;<br><input type="submit" class="btn btn-success" style="position: absolute; left: 0;" value="Voglio pubblicare la mia foto">';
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

<style>
      /* Caricamento in progress */
    .blink_me {
        animation: blinker 1s linear infinite;
    }

    @keyframes blinker {
        50% {
            opacity: 0;
        }
    }
</style>

<!-- Attenzione modificare url nel file js se cambia il dominio -->
<script type="text/javascript" src="<?php bloginfo('stylesheet_directory') ?>/js/microsluploadimage.js"></script>	

<!-- Da eliminare se non utilizzo più angular -->
<!-- script type="text/javascript" src="<?php bloginfo('stylesheet_directory') ?>/js/microslangularuploadfile.js"></script-->	
<!-- script type="text/javascript" src="<?php bloginfo('stylesheet_directory') ?>/js/angular-file-upload-2.1.4/angular-file-upload.min.js"></script-->


<?php if ($mod_pagamento === '1') { ?> 
    <!--  Gestione Redirect per utilizzo paypal -->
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
<?php } ?>

<body>
<?php include "navigation.php"; ?>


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
            <li <?php echo $mynavb[0] ?>><a data-toggle="pill" href="#home">La tua posizione</a></li>
            <li <?php echo $mynavb[1] ?>><a data-toggle="tab" href="#menu1">Ricarica</a></li>
            <li <?php echo $mynavb[2] ?>><a data-toggle="tab" href="#menu2">Imposta il profilo</a></li>
            <li <?php echo $mynavb[3] ?>><a data-toggle="tab" href="#menu3">Modifica Foto</a></li>
            <li <?php echo $mynavb[4] ?>><a data-toggle="tab" href="#menu4">Rimborsi</a></li>
            <li <?php echo $mynavb[5] ?>><a data-toggle="tab" href="#menu5">Dettaglio prestiti</a></li> 
            <li <?php echo $mynavb[6] ?>><a data-toggle="tab" href="#menu6">Dettaglio progetti</a></li> 
            <li <?php echo $mynavb[7] ?>><a data-toggle="tab" href="#menu7">Cambia la Password</a></li> 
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
                        <br>
                        <a href="<?php echo site_url('microsol-scelta-progetto'); ?>" ><button type="button" class="btn btn-success">Scegli un microcredito</button></a>
            
                        <h4>Il tuo profilo:</h4>
                    
                        <p> <span class="glyphicon glyphicon-arrow-right"></span> I prestiti vengono effettuati a nome di: <b class="euro"><?php echo $myportafoglio[0]->nome ?> <?php echo $myportafoglio[0]->cognome ?> </b> </p>
                        <p>La tua foto <a data-toggle="tab" href="#menu3">
                        <?php echo $msgfotopubblica ?></a></p>
                        <img name='id_foto' id='id_foto' src="<?php echo $foto_img ?>" height="150px" width="200px"/>
                        <br><br>                   
                    </div>
                    <div class="col-xs-12 col-sm-12 col-md-5 col-lg-5" > 
                        <h4>I tuoi microcrediti:</h4>
                        <p> <span class="glyphicon glyphicon-arrow-right"></span> Hai versato complessivamente in Micro Sol :<b class="euro"> <?php echo $myportafoglio[0]->totale_inserito ?> <span class="glyphicon glyphicon-euro"></span> </b></p>                 
                        <p> <span class="glyphicon glyphicon-arrow-right"></span> Hai in portafoglio:<b class="euro"> <?php echo $myportafoglio[0]->valcaricato ?> <span class="glyphicon glyphicon-euro"></span> </b> da impegnare in progetti</p>               
                        <p> <span class="glyphicon glyphicon-arrow-right"> </span> Hai effettuato: <b class="euro"><?php echo count($prestiti) ?> </b> prestiti
                        <br>
                        per un totale di: <b class="euro"><?php echo $infosintesi[0]->prestato_totale ?>
                        <span class="glyphicon glyphicon-euro"></span></b>
                        <br>
                        Puoi vedere il dettaglio dei
                        <a href="<?php echo site_url() ?>/microsol-personale?mymenu=5" >tuoi prestiti quì</a></p>  
                        <p><span class="glyphicon glyphicon-arrow-right"></span> Hai contribuito alla realizzazione di <b class="euro"> <?php echo count($infosintesi) ?> </b> progetti.
                        <br>
                        Puoi vedere le persone che hai sostenuto
                        <a href="<?php echo site_url() ?>/microsol-personale?mymenu=6" > quì </a></p>
                                
                        <!-- ? #foreach( $infosintesi as $row ) { ?-->
                        <!-- li> <?php echo $row->progetto ?> con un prestito totale di <b class="euro"><?php echo $row->prestato_progetto ?>  <span class="glyphicon glyphicon-euro"></span>  </b> </li -->
                        <!--?  #} ? -->
                    
                        <br>
                    </div>
                </div>
            </div>    
        </div>
    <!--  Fine Gestione Sintesi Posizione -->	  

    <!--  Gestione Ricarica -->  
        <div id="menu1" class="<? echo $mytabs[1] ?>">
            <h3>Portafoglio</h3>
            
            <div class="report">
                <div class="row">
                    <div class="col-xs-3 col-sm-3 col-md-3 col-lg-3" >	
                    </div>
                    <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6" >	
                    <p>Nel tuo portafoglio in Micro Sol ci sono:
                        <b class="euro"><?php echo $myportafoglio[0]->valcaricato ?> <span class="glyphicon glyphicon-euro"></span> </b> disponibili <br/>
                    </p>
                    </div>
                    <div class="col-xs-3 col-sm-3 col-md-3 col-lg-3" >	
                    </div>
                </div>

                <div class="row">
                    <div class="col-xs-3 col-sm-3 col-md-3 col-lg-3" >	
                    </div>

                    <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6" >
                    <form name="datiricarica" id="datiricarica" action="<?php echo site_url().'/microsol-personale?mymenu=1' ?>" method="POST">
                        <input type="hidden" name="myoption" value="RICARICA"/>
                        <div class="form-group" >
                        <label for="mod_pagamento">Seleziona la modalit&agrave; di pagamento ricarica</label>
                            <select name="mod_pagamento" class="form-control">
                                <option value="0">contante</option>  
                                <option value="1">paypal</option>
                                <option value="1">carta credito</option>
                                <option value="2">bonifico bancario -vedi IBAN di seguito-</option>      
                            </select>    
                        </div>
                        <div class="form-group" >
                        <label for="valcaricato">Inserisci importo da caricare nel tuo portafoglio Micro Sol</label>
                            <input type="text" name="valcaricato" class="form-control" id="valcaricato" placeholder="Importo da caricare obbligatorio"  mytype='required;number' onchange="epvalidata_input(this);" value="">
                            <span class="glyphicon glyphicon-ok form-control-feedback sr-only"></span>
                        </div>
                        <input type="button" class="btn btn-success" value='Conferma la ricarica' onclick='epmicro_ricarica(document.datiricarica);'>
                    </form>
                    <p>Microsol IBAN: Conto corrente in Banca Etica intestato a "Micro Sol" IBAN: IT10G0501801600000000147483</p>
                    </div>
                    <div class="col-xs-3 col-sm-3 col-md-3 col-lg-3"> 
                    </div>
                </div>

                <div class="row">
                    <div class="col-xs-3 col-sm-3 col-md-3 col-lg-3"> 
                    </div>
                    
                    <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6" >	
                    <form name="datiback" id="datiback" action="<?php echo site_url(); ?>" method="POST">
                        <input type='submit' class="btn btn-success" value='scegli beneficiario nuovo prestito'>
                    </form>
                    </div>
                    
                    <div class="col-xs-3 col-sm-3 col-md-3 col-lg-3"> 
                    </div>
                    
                </div>
            </div>
        </div>
<!--  Fine Gestione Ricarica -->  

<!-- Gestione impostazione profilo -->    
        <div id="menu2" class="<?php echo $mytabs[2] ?>">
          <h3>Impostazioni</h3>
          <div class="report">
                <div class="row">
                    <div class="col-xs-3 col-sm-3 col-md-3 col-lg-3" >	
                    </div>
                    <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6" >	
                        <p>Il tuo profilo ha le seguenti impostazioni:<br><br>
                        <a href="#" data-toggle="tooltip" class="glyphicon glyphicon-info-sign" title="puoi inpostare il tuo nome reale, restare anonimo, fare microcredito a nome di un'altra persona">
                        Prestito a nome di:</a>
                        <b><?php echo $myportafoglio[0]->nome ?> <?php echo $myportafoglio[0]->cognome ?></b><br>  
                            <br>
                        <a href="#"  class="glyphicon glyphicon-info-sign"  title="Periodicamente dai partner riceviamo delle restituzioni per i microcrediti che effettuiamo. Puoi decidere come impiegare il denaro che ti viene restituito, se prestarlo ad un'altra persona anche in modo automatico, se depositarlo sul tuo portafoglio in Micro Sol e decidere in seguito come utilizzarlo. Puoi anche chiedere la restituzione di quanto presente sul tuo portafoglio." data-toggle="tooltip" data-placement="top" >
                        I rimborsi dai tuoi prestiti verranno:</a>
                        <b><?php echo($myportafoglio[0]->mod_restituzione == 1 ? 'ricaricati nel tuo portafoglio in Micro Sol': 'assegnati automaticamente da noi ad una richiesta in corso')?></b><br>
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
                    Modifica il tuo profilo:
                    <form name="datiprofilo" id="datiprofilo" action="<?php echo site_url().'/microsol-personale?mymenu=2' ?>" method="POST">
                        <input type="hidden" name="myoption" value="MODIFICAPORTAFOGLIO"/>
                        <div class="form-group" >
                        <label for="mod_restituzione">Seleziona la modalit&agrave; di restituzione preferita</label>
                            <select name="mod_restituzione" class="form-control">
                                <option value="1">Ricarica il tuo portafoglio</option>
                                <option value="0">Presta direttamente a nuovo progetto</option>    
                            </select>    
                        </div>
                        <fieldset class='myfieldset'>
                            <div class="form-group" >
                            <label for="nome">Esegui il prestito a nome di:</label>
                                <input type="text" name="nome" class="form-control" id="nome" placeholder="Nome intestatario obbligatorio"  mytype='required;text' onchange="epvalidata_input(this);" value="<?php echo $myportafoglio[0]->nome ?>">
                                <span class="glyphicon glyphicon-ok form-control-feedback sr-only"></span>
                            </div>
                            <div class="form-group" >
                            <label for="cognome">Esegui il prestito a cognome di:</label>
                                <input type="text" name="cognome" class="form-control" id="cognome" placeholder="Cognome intestatario obbligatorio"  mytype='required;text' onchange="epvalidata_input(this);" value="<?php echo $myportafoglio[0]->cognome ?>">
                                <span class="glyphicon glyphicon-ok form-control-feedback sr-only"></span>
                            </div>
                        </fieldset>
                         <div class="form-group" >
                             <label for="myabilita">Desidero prestare in modalit&agrave; anonima</label>
                            <input type="checkbox" name="myabilita" id="abilita" onchange="if (this.checked ){$('#nome').val('anonimo');$('#cognome').val('anonimo'); $('#myfieldset').prop('disabled','true')} else {$('#nome').val('<?php echo $myportafoglio[0]->nome ?>');$('#cognome').val('<?php echo $myportafoglio[0]->cognome ?>'); $('#myfieldset').prop('disabled','')}">
                        </div>
                        <input type="button" class="btn btn-default" value='Conferma la modifica del profilo' onclick='epvalida_form(document.datiprofilo)'>
                    </form>
                </div>
                    <div class="col-xs-3 col-sm-3 col-md-3 col-lg-3"> 
                </div>
               </div>
        </div>
        </div>
<!--  Fine Gestione impostazione profilo -->

<!-- Gestione impostazione foto -->
        <div id="menu3" class="<?php echo $mytabs[3] ?>">
		
			<h3>Carica o cambia l'immagine del tuo profilo</h3>
            <div class="report">
                <div class="row">
                    <div class="col-xs-2 col-sm-2 col-md-2 col-lg-2" >	
                    </div>
                    <div class="col-xs-8 col-sm-8 col-md-8 col-lg-8" >
                      <table class= "report"><tr>
                        <td valign="top" align="left">
                            <?php echo $mypubbottone ?>
                        </td>
                        <td valign="top" align="center">   
                        <!-- From per upload il file -->
                        <form method="post" action="" enctype="multipart/form-data">
                            <input hidden type="text" id="filedest" value="<?php echo 'IMGprofilo_'.$id_portafoglio ?>">
                            
                            <!-- Spazio Immagine di preview-->
                            <!--div -->
                                <img id="uploadPreview" style="width: 110px; height: 120px;" src="<?php echo $foto_img ?>"/>
                                <input hidden  type="button" style="visibility:hidden;" class="btn btn-success" value="Carica" id="but_upload" >
                            <!--/div-->
                            <br>
                            <!-- Messagi di warning o erore -->
                            <div id="messaggi" class="" name="messaggi"></div>
							</form
                        
                        
                        
                            <!-- Spazio Indicazioni di caricamento -->
                            <div align='center' id="indicazioni" class="alert alert-info" name="messaggi">
                                Selezione l'immagine che vuoi caricare.
                                Attenzione il formato deve essere <b>jpg</b> di dimensione <b>minore di 512Kb<b><br>
                                <input type="file" id="fileToUpload" name="fileToUpload" onchange="PreviewImage();" accept=".jpg, .jpeg" />
                            </div> 
						</td>			
                        
						</tr>
						</table>  
                        
                        
                        
                 </div>
                 <div class="col-xs-2 col-sm-2 col-md-2 col-lg-2">
                </div>
            </div>
            </div>
         </div>
           
            <!-- div id="ng-app" ng-app="microimmagineupload" ng-controller="AppController">
                <h3>Carica o cambia l'immagine per il tuo profilo</h3>
                 <div class="report">
                    <div class="row">
                    <div class="col-xs-2 col-sm-2 col-md-2 col-lg-2" >	
                    </div>
                    <div class="col-xs-8 col-sm-8 col-md-8 col-lg-8" >
                        <p>Puoi caricare la nuova immagine per rappresentare il tuo profilo.<br><br>
                            Il file deve essere in formato JPG di dimensione massima 500KB<br>
                            
                            <--?php echo $mypubbottone ?>
                            <br>
                            
                           <input type="file"   nv-file-select="" uploader="uploader" filters='fotoimageFilter' />
                        </p>
                        <div ng-switch on="uploader.queue.length">
                        <div  ng-switch-when='0'>
                           <p><table><tr><td>Immagine attuale<br>
                            <br>
                                <img src="<-?php echo $foto_img ?>" height="" width="200px"/>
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
                                    <span ng-show="uploader.isHTML5">Dimensione: {{ item.file.size/1024/1024|number:2 }} MB<span><br>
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
                                        <span class="glyphicon glyphicon-upload"> Upload</span>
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
            </div -->
        
<!--  Fine Gestione foto -->  



<!-- Gestione Rimborsi -->    
        <div id="menu4" class="<?php echo $mytabs[4] ?>">
          <h3>Rimborsi</h3>		
            <div class="report"><p>
            Per la richiesta di rimborso, contatta Microsol ai numeri sotto riportati
            </div>
        </div>
<!-- Fine Gestione Rimborsi -->

<!--  Gestione Dettaglio prestiti-->	  
        <div id="menu5" class="<?php echo $mytabs[5] ?>">
            <h3>Elenco in dettaglio dei tuoi prestiti:</h3>
            <div class="report"><br>
                <table id="mytabellaprestiti" class="table table-striped table-bordered" data-page-length='15' cellspacing="0" width="100%">
                    <thead>
                        <tr class="success">  
                        <th><h6>Data</h6></th>
                        <th><h6>Euro prestiti</h6></th>
                        <th><h6>Da</h6></th>
                        <th><h6>Progetto</h6></th>
                        <th><h6>Richiedente</h6></th>
                        <th><h6>Stato</h6></th>
                        <th><h6>Modalit&agrave;</h6></th>
                        <th><h6>Reso</h6></th>
                        <th><h6>il</h6></th>
                         <th><h6>Situazione rimborso</h6></th>   
                        </tr>
                    </thead>
                <tbody>
                </tbody>
                </table>
            </div>
        </div>
<!--  Fine Gestione dettaglio prestiti -->

<!--  Gestione Dettaglio progetti-->	  
        <div id="menu6" class="<?php echo $mytabs[6] ?>">
            <h3>Elenco dei progetti che hai sostenuto:</h3>
            <div class="report"><br>
                <table id="mytabellaprogetti" class="table table-striped table-bordered" data-page-length='5' cellspacing="0" width="100%">
                    <thead>
                        <tr class="success">  
                        <th><h6>Euro prestati</h6></th>
                        <th><h6>Progetto</h6></th>
                        <th><h6>Richiedente</h6></th>
                        <th><h6>Et&agrave;</h6></th>
                        <th><h6>Nazione</h6></th>
                        <th><h6>Inizio</h6></th>
                        <th><h6>Termine</h6></th>
                        <th><h6>Richiesta</h6></th>
                        <th><h6>Finanziati</h6></th>
                         <th><h6>Aggiornamenti</h6></th>   
                        </tr>
                    </thead>
                <tbody>
                </tbody>
                </table>
            </div>    
        </div>
<!--  Fine Gestione dettaglio progetti -->

<!-- Gestione Password -->    
        <div id="menu7" class="<?php echo $mytabs[7] ?>">
            <h2><?php echo $esitorecuperapass ?></h2>  
          <h3>Cambia la tua password</h3>
          <div class="report">
            <div class="row">
                <div class="col-xs-3 col-sm-3 col-md-3 col-lg-3" >	
                </div>

                <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6" >
                <form name="cambiapasswordform" id="cambiapasswordform" action="<?php echo site_url().'/microsol-personale?mymenu=7' ?>" method="post" novalidate="novalidate">
                <input type="hidden" name="myoption" value="CAMBIAPASS" />
                
                <fieldset class='myfieldset'>
                    <div class="form-group" >
                    <label for="userpass">Inserisci una password che ti ricorderai:</label>
                        <input type="password" name="userpass" class="form-control" id="userpass" placeholder="password obbligatoria"  mytype='required;text' onchange="epvalidata_input(this);" value="">
                        <span class="glyphicon glyphicon-ok form-control-feedback sr-only"></span>
                    </div>
                    <div class="form-group" >
                    <label for="user_repass">Ridigita la password per controllo:</label>
                        <input type="password" name="userrepass" class="form-control" id="userrepass" placeholder="ridigita la password obbligatorio"  mytype='required;text' onchange="epvalidata_input(this);" value="">
                        <span class="glyphicon glyphicon-ok form-control-feedback sr-only"></span>
                    </div>    
                </fieldset>
                        
                    <input type="button"class="btn btn-default" onclick='var tmpform=document.cambiapasswordform; if (tmpform.userrepass.value != tmpform.userpass.value ){alert("Le due password inserite devono essere uguali"); epset_classerror(tmpform.userrepass); epset_classerror(tmpform.userpass); return}; epvalida_form(tmpform);' value="Conferma" /> 
                </form>
                </div>
                <div class="col-xs-3 col-sm-3 col-md-3 col-lg-3"> 
                </div>
            </div>      
        </div>
          
<!-- Fine Gestione Password -->

        </div>
<!-- Fine DIV TAB -->
        
    </div>  <!-- tab content-->
	
	<div class="col-xs-0 col-sm-0 col-md-1 col-lg-1"> 
        </div>
    </div>
    
  <br><br>    
</div>  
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
    lengthMenu: [ 5, 20, 50, 100, 200 ],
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
        { data: 'data_restituzione', className: "hidden-xs hidden-ms"},
       { data: 'situazione_rimborso' }
         ]   

} );
/**  fine tabella prestiti **/

/**  inizio tabella progetto **/
$('#mytabellaprogetti').DataTable( {
    data: progetti,
    lengthMenu: [ 5, 20, 50, 100, 200 ],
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
        { data: 'tot_prestato', className: "hidden-xs hidden-ms"},
        
        { data: 'aggiornamenti'},
    ]   

} );
/**  fine tabella progetto **/
</script>

<?php get_footer(); ?>