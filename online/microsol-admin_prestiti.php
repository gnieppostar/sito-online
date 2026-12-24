    <?php
/*
Template Name: microsol-admin_prestiti
Theme URI: 
Description: Gestisce i progetti lato amministratore
Version: 1.0
Author: EP
Author URI:
Tags:
*/
get_header();
# Private functions
function get_and_escape($myvar) {
    return filter_input(INPUT_POST, $myvar);
    #return mysql_real_escape_string(filter_input(INPUT_POST, $myvar));		
}

# Authorization control
global $current_user;
if ( ! is_user_logged_in()) {
    #ridirigo alla pagina di login
    wp_redirect( wp_login_url(get_permalink()), $status );
    exit;
}

if (user_can( $current_user, "administrator") != true) {
    #ridirigo alla pagina di login
    wp_redirect( wp_login_url(get_permalink()), $status );
    exit;
}

# Body code: global variable
global $wpdb;
$debug=false;
$myoption=filter_input(INPUT_POST, 'myoption');
$myoption=($myoption != null ? $myoption : 'LM');
$id_prestito=filter_input(INPUT_POST, 'id_prestito');
$id_progetto=filter_input(INPUT_POST, 'id_progetto');
$id_new_progetto=filter_input(INPUT_POST, 'id_new_progetto');
$id_portafoglio=filter_input(INPUT_POST, 'id_portafoglio');
$rata=filter_input(INPUT_POST, 'rata');



$portafoglio='';
$progetti='';
$success=false;

# Body code
switch ($myoption)  {
    case ('D'): #Delete
        $myquery1='UPDATE micro_prestito SET eliminato=CASE WHEN eliminato=0 THEN 1 WHEN eliminato=1 THEN 0 END WHERE id_prestito="'.$id_prestito.'"';
    break;
    case ('P'): #Paied
        $myquery1='UPDATE micro_prestito SET pagato=CASE WHEN pagato=0 THEN 1 WHEN pagato=1 THEN 0 END, data_pagamento=CASE WHEN pagato=1 THEN now() WHEN pagato=0 THEN NULL END WHERE id_prestito="'.$id_prestito.'"';   
    break;
}
if ( $myoption === 'D' || $myoption === 'P' ) {
    $myoption = 'LM';
    $myresult = $wpdb->get_results($myquery1);
    if ($wpdb->last_error) {
        microsol_error ($wpdb->last_error);
    }
    $success='Modificata accettazione pagamento';
}

## Inserisci un nuovo prestito
if ($myoption === 'INSERISCI_PRESTITO') {
    $id_portafoglio_prestito = get_and_escape('id_portafoglio');
    $importo_prestito = get_and_escape('importo');

    $myquery1 ="INSERT INTO micro_prestito ";
    $myquery1.="(id_progetto, id_portafoglio, anomedi, acognomedi, importo_prestato, data_prestito, mod_pagamento )";
    $myquery1.="VALUES ";
    $myquery1.="('".$id_new_progetto."', '".$id_portafoglio_prestito."', '".get_and_escape('nome')."', '".get_and_escape('cognome')."', '".$importo_prestito."', now(), '".get_and_escape('mod_pagamento')."' )";
    $myresult = $wpdb->query($myquery1);
    if ($wpdb->last_error) {
        microsol_error ($wpdb->last_error);
    }

    // Invalidate cached home/dashboard totals so the new loan is reflected immediately.
    if ($myresult !== false) {
        wp_cache_flush();
    }

    if ($id_portafoglio_prestito && $importo_prestito !== null && $importo_prestito !== '') {
        $myquery2 = "UPDATE micro_portafoglio SET valcaricato = (valcaricato - '".$importo_prestito."') WHERE id_portafoglio='".$id_portafoglio_prestito."'";
        $myresult = $wpdb->query($myquery2);
        if ($wpdb->last_error) {
            microsol_error ($wpdb->last_error);
        }
    }

    $myoption = 'LM';
    $success='Prestito inserito';

    if (filter_input(INPUT_POST, 'mailinviaflag') === 'SI') {
        ep_user_mail(filter_input(INPUT_POST, 'mailsostenitore'), filter_input(INPUT_POST, 'mailcontent'));

    }
}




## RESO - Finanzia un nuovo prestito con l'importo del reso
if ($myoption === 'FINANZIA_PROGETTO') {
    $myquery ="INSERT INTO micro_prestito ";
    
    $myquery.="(id_daprestito, id_portafoglio, anomedi, acognomedi, importo_prestato, data_prestito, mod_pagamento, data_pagamento, pagato, id_progetto) ";
    $myquery.="(SELECT id_prestito, id_portafoglio, anomedi, acognomedi, importo_prestato, now(), '5', now(), '1', '".$id_new_progetto."' ";
    $myquery.="FROM micro_prestito a WHERE  id_prestito='".$id_prestito."')";
    $myresult = $wpdb->query($myquery);
    if ($wpdb->last_error) {
      microsol_error ($wpdb->last_error);    
        
    }
     
    
    if ($myresult === 1) {
        ## ripresto una rata a un nuovo prestito 
        $myquery ="UPDATE micro_prestito SET importo_prestato =  ".$rata." WHERE id_prestito= '".$wpdb->insert_id."'";  
        
        # $myquery1 ="UPDATE micro_prestito SET restituito='2', data_restituzione=now() WHERE id_prestito='".$id_prestito."'";
        
        $myresult = $wpdb->query($myquery);
        if ($wpdb->last_error) {
           microsol_error ($wpdb->last_error);
        }
        
        ## aggiorno importo ripresato  
        $myquery ="UPDATE micro_prestito SET importo_reso= (importo_reso + ".$rata.") 
                    WHERE  id_prestito='".$id_prestito."'";
  
   
        $myresult = $wpdb->query($myquery);
        if ($wpdb->last_error) {
            microsol_error ( $wpdb->last_error);
        }
    }
    $success='Prestito assegnato ad un nuovo progetto';
    $myoption = 'RESO_PROGETTO';
    
    
     $myquery3 ="SELECT importo_prestato, importo_reso from micro_prestito WHERE id_prestito='".$id_prestito."'"; 
   $myresult = $wpdb->get_results($myquery3);
        if ($wpdb->last_error) {
            microsol_error ( $wpdb->last_error);
        }
    $myprestato=$myresult[0]->importo_prestato;
    $myreso=$myresult[0]->importo_reso;
    if ( $myresult[0]->importo_reso >= $myresult[0]->importo_prestato) {
         $myquery1 ="UPDATE micro_prestito SET restituito='2', data_restituzione=now() WHERE id_prestito='".$id_prestito."'";
         $myresult = $wpdb->query($myquery1);
         if ($wpdb->last_error) {
             microsol_error ($wpdb->last_error);
        }
    } 
    
 
    
    
    
    
    
     if (filter_input(INPUT_POST, 'mailinviaflag') === 'SI') {
        ep_user_mail(filter_input(INPUT_POST, 'mailsostenitore'), filter_input(INPUT_POST, 'mailcontent'));
      } 
}

## RESO -Ricarica il Portafoglio da Reso e aggiorna tabella prestito a restitutito
if ($myoption === 'RICARICA_PORTAFOGLIO') {
   # $myquery1 ="UPDATE micro_portafoglio SET valcaricato=(valcaricato+(SELECT importo_prestato FROM micro_prestito c WHERE c.id_prestito=".$id_prestito.")) WHERE id_portafoglio='".$id_portafoglio."'";
    
    
    $myquery1 ="UPDATE micro_portafoglio SET totale_inserito = GREATEST(totale_inserito, valcaricato + ".$rata."),
                 valcaricato = (valcaricato + ".$rata.")
                 WHERE id_portafoglio='".$id_portafoglio."'";
     $myresult = $wpdb->query($myquery1);
    if ($wpdb->last_error) {
        microsol_error ( $wpdb->last_error);
    }
    
     
    
    
    $myquery1 ="INSERT INTO micro_restituzioni ";
   $myquery1.="(id_prestito, id_progetto, id_portafoglio, importo_reso, data_reso) ";
    $myquery1.="VALUES ";
 $myquery1.="('".$id_prestito."','".$id_progetto."','".$id_portafoglio."','".$rata."', NOW() )";
   # $myquery1.= 'SELECT (importo_reso FROM micro_restituzioni WHERE id_reso = a.id_reso) as rata_restituita, ';
   $myresult = $wpdb->query($myquery1);
 if ($wpdb->last_error) {
   microsol_error ( $wpdb->last_error);
 }
    
    
     $myquery1 ="UPDATE micro_prestito SET importo_reso= (importo_reso + ".$rata.") WHERE id_prestito= '".$id_prestito."'";
  
   # $myquery1.= 'SELECT (importo_reso FROM micro_restituzioni WHERE id_reso = a.id_reso) as rata_restituita, ';
   $myresult = $wpdb->query($myquery1);
 if ($wpdb->last_error) {
   microsol_error ( $wpdb->last_error);
 }
    
   $myquery3 ="SELECT importo_prestato, importo_reso from micro_prestito WHERE id_prestito='".$id_prestito."'"; 
   $myresult = $wpdb->get_results($myquery3);
        if ($wpdb->last_error) {
            microsol_error ( $wpdb->last_error);
        }
    $myprestato=$myresult[0]->importo_prestato;
    $myreso=$myresult[0]->importo_reso;
    if ( $myresult[0]->importo_reso >= $myresult[0]->importo_prestato) {
         $myquery1 ="UPDATE micro_prestito SET restituito='1', data_restituzione=now() WHERE id_prestito='".$id_prestito."'";
         $myresult = $wpdb->query($myquery1);
         if ($wpdb->last_error) {
             microsol_error ($wpdb->last_error);
        }
    } 
    
    
    
    $success='Prestito restituito sul portafoglio del sostenitore';
    $myoption = 'RESO_PORTAFOGLIO';
    
    ## invio mail 
    #mailoggetto
                
      if (filter_input(INPUT_POST, 'mailinviaflag') === 'SI') {
        ep_user_mail(filter_input(INPUT_POST, 'mailsostenitore'), filter_input(INPUT_POST, 'mailcontent'));
      } 
}


# Recupero Portafoglio
$myquery = 'SELECT * FROM micro_portafoglio WHERE id_portafoglio="'.$id_portafoglio.'"'; 
$myportafoglio = $wpdb->get_results($myquery);
if ($wpdb->last_error) {
    microsol_error ($wpdb->last_error, 'PERSONALE');
}



## Seleziona il portafoglio ed i progetti
if ($myoption === 'RESO_PORTAFOGLIO' || $myoption === 'RESO_PROGETTO' || $myoption === 'NUOVO_PRESTITO') {
    
    $myquery1="SELECT p.*, u.user_email AS mailsostenitore FROM micro_portafoglio p LEFT JOIN wp_users u ON u.id = p.wp_iduser";    
    if ($id_portafoglio) { 
        $myquery1.=" WHERE p.id_portafoglio='".$id_portafoglio."'";
    }
    $portafoglio = $wpdb->get_results($myquery1);
    if ($wpdb->last_error) {
         microsol_error ($wpdb->last_error);
    }
    
    $myquery1 ="SELECT id_progetto, progetto, nomerichiedente, cognomerichiedente, file_img,  ";
    
    $myquery1.="(importo_richiesto-(SELECT IFNULL(sum(importo_prestato),0) FROM micro_prestito b WHERE b.id_progetto=a.id_progetto)) as val_mancante ";
    $myquery1.="FROM micro_progetto a WHERE pubblicato=1 AND archiviato=0 AND eliminato=0";
    $progetti = $wpdb->get_results($myquery1);
    if ($wpdb->last_error) {
        microsol_error ($wpdb->last_error);
    }
    
}


 



## Visualizza  Lista Movimenti prestiti o il movimento specifico x progetto o sostenitore o prestito
$visualizza_prestiti=false;
if ( $myoption === 'LM' || $myoption === 'RESO_PORTAFOGLIO' || $myoption === 'RESO_PROGETTO' || $myoption === 'NUOVO_PROGETTO') {
    $myquery  =  'SELECT *, ';
    $myquery .= 'DATE_FORMAT(data_prestito, "%d/%m/%Y") as data_prestito_ita, DATE_FORMAT(data_restituzione, "%d/%m/%Y") as data_restituzione,';
    $myquery .= 'DATE_FORMAT(data_prestito, "%Y%m%d") as data_o_prestito_ita, DATE_FORMAT(data_restituzione, "%Y%m%d") as data_o_restituzione, ';
    $myquery .= '(SELECT progetto FROM micro_progetto b WHERE b.id_progetto = a.id_progetto) as progetto, ';
    $myquery .= '(SELECT file_img FROM micro_progetto b WHERE b.id_progetto = a.id_progetto) as file_img, ';
    $myquery .= '(SELECT archiviato FROM micro_progetto b WHERE b.id_progetto = a.id_progetto) as stato_progetto, ';
    $myquery .= '(SELECT aggiornamenti FROM micro_progetto b WHERE b.id_progetto = a.id_progetto) as aggiornamento, ';
    $myquery .= '(SELECT DATE_FORMAT(data_restituzione_prestito, "%d/%m/%Y") as data_prevista_restituzione FROM micro_progetto b WHERE b.id_progetto = a.id_progetto) as data_prevista_restituzione, ';
    $myquery .= '(SELECT concat(nomerichiedente," ", cognomerichiedente) FROM micro_progetto b WHERE b.id_progetto = a.id_progetto) as richiedente, ';
    $myquery .= '(SELECT concat(user_nicename," ", user_email) FROM wp_users WHERE id = a.id_portafoglio) as wpaccount, ';
    $myquery .= '(SELECT concat(nome," ",cognome) FROM micro_portafoglio p WHERE p.id_portafoglio = a.id_portafoglio) as sostenitore, ';
    $myquery .= '(SELECT user_email FROM wp_users u, micro_portafoglio p WHERE u.id=p.wp_iduser AND p.id_portafoglio = a.id_portafoglio) as mailsostenitore, ';
    $myquery .= '(SELECT mod_restituzione FROM micro_portafoglio WHERE id_portafoglio = a.id_portafoglio) as mod_restituzione, ';
   
    $myquery .= 'DATE_FORMAT(data_pagamento, "%d/%m/%Y") as data_pagamento, DATE_FORMAT(data_pagamento, "%Y%m%d") as data_o_pagamento ';
    $myquery .= 'FROM micro_prestito a WHERE 1';
    if ($id_prestito) {
        $myquery .= " AND a.id_prestito ='".$id_prestito."'";
    }
    if ($id_portafoglio) {
        $myquery .= " AND a.id_portafoglio ='".$id_portafoglio."'";
    }
     if ($id_progetto) {
        $myquery .= ' AND a.id_progetto="'.$id_progetto.'"';
    }
    $myquery .=' ORDER BY data_prestito DESC, id_prestito DESC;';
    $prestiti = $wpdb->get_results($myquery);
    if ($wpdb->last_error) {
        microsol_error ($wpdb->last_error);
    }
    $visualizza_prestiti=true;
}


 


# View 
$classcol_1='col-xs-0 col-sm-0 col-md-1 col-lg-1';
$classcol_2='col-xs-12 col-sm-12 col-md-10 col-lg-10';
$classcol_3='col-xs-0 col-sm-0 col-md-1 col-lg-1';
echo '<br><br>';
$debug=False;
if ($debug) {
    echo 'Inizio Debug ----------<br>';
    echo 'option="'.$myoption.'" <br>';
    echo 'id_prestito="'.$id_prestito.'" <br>';
    echo 'id_progetto="'.$id_progetto.'" <br>';
    echo 'id_portafoglio="'.$id_portafoglio.'" <br>';
    echo 'myquery8="'.$myquery8.'" <br>';
   echo 'myquery1="'.$myquery1.'" <br>';
   echo 'myquery="'.$myprestato.'" <br>';
     echo 'myquery="'.$myreso.'" <br>';
 
    echo 'flag ="'.filter_input(INPUT_POST, 'mailinviaflag').'" <br>';
    echo 'Indirizzo ="'. filter_input(INPUT_POST, 'mailsostenitore').'" <br>';
    echo 'testo ="'.filter_input(INPUT_POST, 'mailcontent').'" <br>';
    echo 'Fine Debug ----------<br>';
}
?>

<form name="dati" id="dati" action="<?php echo site_url() ?>/microsol-admin_prestiti" method="POST">  
    <input type="hidden" name="myoption" value=""/>
    <input type="hidden" name="id_prestito" value=""/>
    <input type="hidden" name="id_portafoglio" value=""/>
</form>    


<body>
<?php include "navigation.php"; ?>
<div class="container-fluid" >
    
   <div class="row"> 
        <div class="<?php echo $classcol_1 ?>">              
        </div>
         <div class="<?php echo $classcol_2 ?>" >
            <ul class="nav nav-tabs">
            <li role="presentation" class=''><a href="<?php echo site_url() ?>/microsol-admin_sintesi">Home Sintesi Microsol</a></li>  
            <li role="presentation" class=''><a href="<?php echo site_url() ?>/microsol-admin_progetti">Lista Progetti</a></li>
            <li role="presentation"> <a href="<?php echo site_url() ?>/microsol-admin_profili">Lista Utenti</a></li>
            <li role="presentation" class='active'><a href="<?php echo site_url() ?>/microsol-admin_prestiti">Lista Prestiti</a></li>
            </ul>
         </div>    
        <div class="<?php echo $classcol_3 ?>" > 
        </div>
    </div>

<!-- Visualizza Lista dei prestiti o movimenti -->   
<?php if ($visualizza_prestiti) { ?>

<?php if ($success) { ?>
    <div class="row">
        <div class="<?php echo $classcol_1 ?>" >              
        </div>
        <div  class="<?php echo $classcol_2 ?> bg-success">
            <h3>Operazione conclusa con successo: <?php echo $success ?></h3>
        </div>
        <div class="<?php echo $classcol_3 ?>" >      
        </div>
    </div>
  <?php } ?>  

    <div class="row">
        <div class="<?php echo $classcol_1 ?>" >              
        </div>
        <div class="<?php echo $classcol_2 ?>" >     
            <h1>Pannello Gestione Prestiti</h1>
            <?php if ($myoption === 'LM' ) { ?>
            <input type="button" value='Nuovo Prestito'  onclick='document.dati.myoption.value="NUOVO_PRESTITO"; document.dati.submit();'>
            <?php } ?>
        </div>
        <div class="<?php echo $classcol_3 ?>" >      
        </div>
    </div>

    <br>
    <div class="row"> 	
        <div class="<?php echo $classcol_1 ?>" >              
        </div>
        <div class="<?php echo $classcol_2 ?>" >     
             <table id="mytabellaprestitiadmin" class="table table-striped table-bordered" data-page-length='100' cellspacing="0" width="100%">
                <thead>
                    <tr class="success">  
                    <th><h6>Data</h6></th>
                    <th><h6>Da</h6></th>
                    <th><h6>Euro prestati </h6></th>
                     <th><h6>Reso parziale (somma)</h6></th>   
                    <th><h6>Progetto</h6></th>
                    <th><h6>Richiedente</h6></th>
                    <th><h6>Prevista restituzione</h6></th>
                    <th><h6>Stato</h6></th>
                    <th><h6>Aggiornamenti</h6></th>    
                    <th><h6>Pagato</h6></th>
                    <th><h6>il</h6></th>
                    <th><h6>Modalit&agrave;</h6></th>
                    <th><h6>Reso</h6></th>
                    <th><h6>il</h6></th>
                    <th><h6>Richiesta</h6></th>
                    </tr>
                </thead>
            <tbody>
            </tbody>
            </table>
        </div>
        <div class="<?php echo $classcol_3 ?>" >      
        </div>
    </div>
    
    <?php } ?>
    <!-- Fine colonna Visualizza Lista dei prestiti o movimenti -->   
   
    <!-- colonna Visualizza potafoglio per i resi  -->   
   <?php if ($myoption === 'RESO_PORTAFOGLIO') {  ?>
   <div class="row"> 	
            <div class="<?php echo $classcol_1 ?>" >              
            </div>
            <div class="<?php echo $classcol_2 ?>" >     
                <table class="table table-striped">
                    <thead>
                        <tr class="success">
                          <th>Utente WP</th>  
                          <th>Nome</th>
                          <th>Cognome</th>
                          <th>Portafoglio</th>
                          <th>Scelta</th>
                        </tr>
                    </thead>
                    <tr>
                        <td><h6><?php echo $portafoglio[0]->wp_iduser ?></h6></td>
                        <td><h6><?php echo $portafoglio[0]->nome ?></h6></td>
                        <td><h6><?php echo $portafoglio[0]->cognome ?></h6></td>
                        <td><h6>EUR <?php echo $portafoglio[0]->valcaricato ?></h6></td>
                        <td><h6><?php echo $portafoglio[0]->mod_restituzione ?></h6></td>
                    </tr>     
                </table>
            </div>
            <div class="<?php echo $classcol_3 ?>" >      
            </div>
        </div>
    <?php } ?>
    <!-- Fine colonna Visualizza potafoglio per i resi -->   
   
    
    <!-- Colonna Visualizza e gestisci reso a portafoglio -->   
    <?php if ($myoption === 'RESO_PORTAFOGLIO' &&  $prestiti[0]->restituito === '0') {  ?>
        <div class="row">
            <div class="<?php echo $classcol_1 ?>" >              
            </div>
            <div class="<?php echo $classcol_2 ?>" >     
                <h1>Il sostenitore ha indicato di rendere l'importo nel proprio portafoglio</h1>
            </div>
            <div class="<?php echo $classcol_3 ?>" >      
          </div>
        </div>
        
        <form name="formsegnala" id="dati" action="<?php echo site_url() ?>/microsol-admin_prestiti" method="POST">  
        <input type='hidden' name='myoption' value="RICARICA_PORTAFOGLIO">
        <input type='hidden' name='id_prestito' value="<?php echo $id_prestito ?>">
        <input type='hidden' name='id_portafoglio' value="<?php echo $id_portafoglio ?>">

        <div class="row">
            <div class="<?php echo $classcol_1 ?>" >              
            </div>
            <div  class="<?php echo $classcol_2 ?>">
                <table>
                    <tr>    
                        <td>Avvisa via mail</td><td><input type="checkbox" name="mailinviaflag" value='SI'></td>
                        
                    </tr>
                    <tr><td><br></td></tr>
                    <tr>
                        <td>Indirizzo Mail Sostenitore</td><td><input type="text" name="mailsostenitore" size='50' value='<?php echo $prestiti[0]->mailsostenitore ?>'></td>
                    </tr>
                    <tr><td><br></td></tr>
                    <tr>
                        <td>Oggetto mail</td><td><input type="text" name="mailoggetto" size='50' value='Micro Sol: Restituzione prestito'></td>
                    </tr>    
                   <tr><td><br></td></tr>
                     <tr>
                        <td>Importo rata: <?php echo $prestiti[0]->importo_prestato - $prestiti[0]->importo_reso ?> € rimanenti</td><td><input type="text" name="rata" size='50' value='<?php echo $prestiti[0]->importo_prestato - $prestiti[0]->importo_reso ?>'></td>
                    </tr>
                    <tr><td><br></td></tr>
                     <tr>
                        <td>Testo</td>
                        <td><input type="text" size ='150' height ='30' name="mailcontent" 
                        value='Ciao <?php echo $prestiti[0]->sostenitore ?>,<br><br>
ti abbiamo restituito
<?php echo $prestiti[0]->importo_prestato - $prestiti[0]->importo_reso ?>
 euro che hai prestato a 
<?php echo $prestiti[0]->richiedente ?> il <?php echo $prestiti[0]->data_prestito_ita ?> per 
<?php echo $prestiti[0]->progetto.".\r\n\r\n" ?><br><br><img src="<?php echo site_url("/wp-content/uploads/").$prestiti[0]->file_img ?>" width="300">
<br><br>Sul tuo portafoglio 
in Micro Sol hai <?php echo $myportafoglio[0]->valcaricato +   $prestiti[0]->importo_prestato - $prestiti[0]->importo_reso ?> euro disponibili.
<br> <br>Potresti destinarli ad una richiesta ora attiva su: https://microsol-onlus.org/microsol-login/<br><br>
 Puoi destinare automaticamente le restituzioni sul tuo portafoglio ad altra persona impostando nella tua area personale
 
la apposita funzione.<br> <br>Grazie  <?php echo $prestiti[0]->sostenitore ?>        <br>della partecipazione solidale e della fiducia.<br><br>
 A presto.' >                      
                            <?php echo "\r\n\r\n" ?> 

                        

</td> </tr>
                    
                    
                    
                    
                    
                </table>
            </div>
            <div class="<?php echo $classcol_3 ?>" >      
            </div>
            </div>
            
            <br>
            
            <div class="row">
                <div class="<?php echo $classcol_1 ?>" >              
                </div>
                <div class="<?php echo $classcol_2 ?>" >     
                    <input type="button" onclick="submit()" value='conferma'> 
                </div>
                <div class="<?php echo $classcol_3 ?>" >      
                </div>
                    </div>
            
            
            
            
           
        </form>
    
    
    <?php }  ?>
    <!-- Fine Colonna Visualizza e gestisci reso a portafoglio -->   
    
    <!-- Colonna Visualizza e gestisci reso progetto - riprestito  -->   
    <?php if ($myoption === 'RESO_PROGETTO' && $prestiti[0]->restituito === '0') {  ?>
        <div class="row">
            <div class="<?php echo $classcol_1 ?>" >              
            </div>
            <div class="<?php echo $classcol_2 ?>" >     
                <h1>Il sostenitore ha indicato di rifinanziare un nuovo progetto</h1>
            </div>
            <div class="<?php echo $classcol_3 ?>" >      
          </div>
        </div>
        
        <div class="row">
            <div class="<?php echo $classcol_1 ?>" >              
            </div>
            <div  class="<?php echo $classcol_2 ?>">
            <form name="datiu" id="datiu" action="" method="POST">
                <input type="hidden" name="myoption" value="FINANZIA_PROGETTO" />
                <input type="hidden" name="id_prestito" value="<?php echo $id_prestito ?>"/>
                <input type="hidden" name="id_portafoglio" value="<?php echo $id_portafoglio ?>"/>
                 <div class="form-group" >
                    <label for="nome">Il prestatore ha deciso di riprestare i <?php echo $prestiti[0]->importo_prestato ?> Euro </label>
                 </div>

                
                
                
                
                
                
                 <div class="form-group" >
                 <label for="id_new_progetto">Seleziona il progetto</label>
                     <select name="id_new_progetto" class="form-control" onchange="updateApplicantPhoto(this);">
                    <?php foreach( $progetti as $row ) {
                        $foto_progetto = trim($row->file_img);
                        if ($foto_progetto && !preg_match('#^https?://#i', $foto_progetto)) {
                            $foto_progetto = site_url('/wp-content/uploads/' . ltrim($foto_progetto, '/'));
                        }
                    ?>
                         <option value="<?php echo esc_attr($row->id_progetto) ?>" data-photo="<?php echo esc_attr($foto_progetto) ?>" data-applicant-name="<?php echo esc_attr($row->nomerichiedente.' '.$row->cognomerichiedente) ?>" data-project-name="<?php echo esc_attr($row->progetto) ?>"> <?php echo esc_html($row->nomerichiedente.' '.$row->cognomerichiedente.' per '.$row->progetto.' mancano Eur '.$row->val_mancante) ?></option>
                     <?php } ?>      
                     </select>    
                 </div>
                 
                 <div class="form-group" id="applicant-photo-container" style="margin-top: 20px;">
                     <label>Foto di <?php echo esc_html($progetti[0]->nomerichiedente.' '.$progetti[0]->cognomerichiedente); ?></label>
                     <div id="applicant-name" style="font-weight: bold;"></div>
                     <div id="applicant-photo" style="text-align: center;">
                         <?php if (!empty($progetti) && !empty($progetti[0]->file_img)) {
                             $foto_iniziale = trim($progetti[0]->file_img);
                             if (!preg_match('#^https?://#i', $foto_iniziale)) {
                                 $foto_iniziale = site_url('/wp-content/uploads/' . ltrim($foto_iniziale, '/'));
                             }
                         ?>
                             <img src="<?php echo esc_attr($foto_iniziale) ?>" width="300" style="max-width: 100%; height: auto;" alt="Foto del richiedente">
                         <?php } ?>
                         
                     </div>
                 </div>
                 
                 <script>
                 function updateApplicantPhoto(selectElement) {
                     var selectedOption = selectElement.options[selectElement.selectedIndex];
                     var applicantName = selectedOption.getAttribute('data-applicant-name') || '';
                     var projectName = selectedOption.getAttribute('data-project-name') || '';
                     var photoSrc = selectedOption.getAttribute('data-photo');
                     document.getElementById('applicant-name').textContent = applicantName;
                     var photoDiv = document.getElementById('applicant-photo');
                     if (photoSrc) {
                         photoDiv.innerHTML = '<img src="' + photoSrc + '" width="310" style="max-width: 100%; height: auto;" alt="Foto di ' + applicantName.replace(/"/g, '&quot;') + '">';
                     } else {
                         photoDiv.innerHTML = '';
                     }

                     var mailContentInput = document.querySelector('input[name="mailcontent"]');
                     if (mailContentInput) {
                         var defaultMailContent = 'Ciao <?php echo addslashes($prestiti[0]->sostenitore) ?>, \n\nabbiamo destinato alla richiesta di <br>\n\n' + applicantName + '<br>\n\n <br>' + (photoSrc ? '<br><img src="' + photoSrc + '" width="300">' : '') + '\n  <br><br> <a href="https://microsol-onlus.org/microsol-scelta-progetto/">Vedi richiesta</a><br>  per\n ' + projectName + '<br> \n<?php echo addslashes($prestiti[0]->importo_prestato) ?> Euro che ti sono stati restituiti da <?php echo addslashes($prestiti[0]->richiedente) ?><br>\n\n<br>  <img src="<?php echo site_url('/wp-content/uploads/').$prestiti[0]->file_img ?>" \n\n<br><br>  Grazie per diffondere solidarietà.   ';
                         mailContentInput.value = defaultMailContent;
                     }
                 }
                 document.addEventListener('DOMContentLoaded', function () {
                     var applicantSelect = document.querySelector('select[name="id_new_progetto"]');
                     if (applicantSelect) {
                         updateApplicantPhoto(applicantSelect);
                     }
                 });
                 </script>
                
                
                 <table>
                    <tr>    
                        <td>Avvisa via mail</td><td><input type="checkbox" name="mailinviaflag" value='SI'></td>
                        
                    </tr>
                    
                    <tr>
                        <td>Indirizzo Mail Sostenitore</td><td><input type="text" name="mailsostenitore" size='50' value='<?php echo $prestiti[0]->mailsostenitore ?>'></td>
                    </tr>    
                    <tr>
                        <td>Oggetto mail</td><td><input type="text" name="mailoggetto" size='50' value='Micro Sol: Restituzione prestito'></td>
                    </tr> 
                     
                     <br>
                    <br>
                     <tr>
                        <td>Importo rata / <?php echo $prestiti[0]->importo_prestato - $prestiti[0]->importo_reso ?> € rimanenti</td><td><input type="text" name="rata" size='50' value='0'></td>
                    </tr>
                    <br>
                     
                     
                     
                     
                     
                    <tr>
                         <td>Testo</td>
                        <td><input type="text" size ='150' height ='100' name="mailcontent" value='Ciao <?php echo $prestiti[0]->sostenitore ?>, 
abbiamo destinato alla richiesta di 


<?php echo $row->nomerichiedente.' '.$row->cognomerichiedente  ?>
<br><br>


<br><br>

per <?php echo $row->progetto ?>,
  <?php echo $prestiti[0]->importo_prestato ?> Euro che ti sono stati restituiti da <?php echo $prestiti[0]->richiedente ?> 
 <br>    <br><br>     Grazie, diffondiamo solidarietà.   '>

                            
                            <?php echo "\r\n\r\n" ?> 




                        
                        </td> 
                    </tr>
                </table>
                
                
                
                
                
                
                
                
                
                
                
                 <input type="button" value='Conferma il prestito' onclick='submit();'>
             </form>  
            </div>
            <div class="<?php echo $classcol_3 ?>" >      
            </div>
        </div>       
    <?php } ?>
    
    
     <!-- Maschera inserimento nuovo prestito -->    
    <?php if ($myoption === 'NUOVO_PRESTITO') { ?>
        <div class="row">
            <div class="<?php echo $classcol_1 ?>" >              
            </div>
            <div class="<?php echo $classcol_2 ?>" >     
               <h1>Inserisci un nuovo prestito</h1>
            </div>
            <div class="<?php echo $classcol_3 ?>" >      
            </div>
        </div>

        <div class="row">
            <div class="<?php echo $classcol_1 ?>" >              
            </div>

              <div class="<?php echo $classcol_2 ?>" >     
                <form name="datiu" id="datiu" action="" method="POST">
                    <input type="hidden" name="myoption" value="INSERISCI_PRESTITO"/>
                     <div class="form-group" >
                    <label for="nome">Nome</label>
                        <input type="text" name="nome" class="form-control" id="nome" placeholder="Nome prestatore obbligatorio"  mytype='required;text' onchange="epvalidata_input(this);" value="">
                        <span class="glyphicon glyphicon-ok form-control-feedback sr-only"></span>
                     </div>
                     <div class="form-group" >
                    <label for="cognome">Cognome</label>
                        <input type="text" name="cognome" class="form-control" id="cognome" placeholder="Cognome prestatore obbligatorio" mytype='required;text' onchange="epvalidata_input(this);" value="">
                        <span class="glyphicon glyphicon-ok form-control-feedback sr-only"></span>
                    </div>

                     <div class="form-group" >
                    <label for="id_portafoglio">Seleziona il prestatore</label>
                        <select name="id_portafoglio" class="form-control" onchange="aggiornaMailSostenitore(this)">
                       <?php foreach( $portafoglio as $row ) { ?>
                            <option value="<?php echo $row->id_portafoglio ?>" data-mail="<?php echo esc_attr($row->mailsostenitore); ?>"> <?php echo $row->nome.' '.$row->cognome ?></option>
                        <?php } ?>      
                        </select>    
                    </div>

                    <script>
                    function aggiornaMailSostenitore(select) {
                        var mail = select.options[select.selectedIndex].getAttribute('data-mail') || '';
                        var mailInput = document.getElementById('mailsostenitore');
                        if (mailInput) {
                            mailInput.value = mail;
                        }
                    }
                    document.addEventListener('DOMContentLoaded', function () {
                        var select = document.querySelector('select[name="id_portafoglio"]');
                        if (select && select.options.length) {
                            aggiornaMailSostenitore(select);
                        }
                    });
                    </script>

                    <div class="form-group" >
                    <label for="id_progetto">Seleziona il progetto</label>
                        <select name="id_new_progetto" class="form-control" onchange="mostraFotoProgetto(this)">
                       <?php foreach( $progetti as $row ) {
                            $foto_progetto = trim($row->file_img);
                            if ($foto_progetto && !preg_match('#^https?://#i', $foto_progetto)) {
                                $foto_progetto = site_url('/wp-content/uploads/' . ltrim($foto_progetto, '/'));
                            }
                       ?>
                            <option value="<?php echo esc_attr($row->id_progetto) ?>" data-foto="<?php echo esc_attr($foto_progetto) ?>" data-beneficiario="<?php echo esc_attr($row->nomerichiedente.' '.$row->cognomerichiedente) ?>" data-progetto="<?php echo esc_attr($row->progetto) ?>"> <?php echo esc_html($row->nomerichiedente.' '.$row->cognomerichiedente.' per '.$row->progetto.' mancano Eur '.$row->val_mancante) ?></option>
                        <?php } ?>      
                        </select>
                        <div id="foto-progetto-selezionato" style="margin-top:20px;text-align:center;"></div>
                    </div>

                    <script>
                    function mostraFotoProgetto(select) {
                        var foto = select.options[select.selectedIndex].getAttribute('data-foto');
                        var beneficiario = select.options[select.selectedIndex].getAttribute('data-beneficiario') || '';
                        var progetto = select.options[select.selectedIndex].getAttribute('data-progetto') || '';
                        document.getElementById('foto-progetto-selezionato').innerHTML = foto
                            ? '<img src="' + foto + '" width="300" style="max-width:100%;height:auto" alt="Foto del beneficiario">'
                            : '';
                        aggiornaMailNuovoPrestito(beneficiario, progetto, foto, select.options[select.selectedIndex].value);
                    }

                    function aggiornaMailNuovoPrestito(beneficiario, progetto, foto, idProgetto) {
                        var importoInput = document.getElementById('importo');
                        var importo = importoInput ? importoInput.value : '';
                        var nomeInput = document.getElementById('nome');
                        var cognomeInput = document.getElementById('cognome');
                        var nome = nomeInput ? nomeInput.value.trim() : '';
                        var cognome = cognomeInput ? cognomeInput.value.trim() : '';
                        var prestatore = [nome, cognome].filter(Boolean).join(' ');
                        var mailInput = document.getElementById('mailcontent');
                        if (!mailInput) {
                            return;
                        }

                        var linkBeneficiario = 'https://microsol-onlus.org/microsol-scelta-progetto/?id_progetto=' + encodeURIComponent(idProgetto || '');
                        var intestazione = prestatore ? 'Ciao ' + prestatore + ',\n\n' : 'Ciao,\n\n';
                        var testo = intestazione +
                            'abbiamo effettuato un nuovo prestito di ' + importo + ' euro a favore di <a href="' + linkBeneficiario + '">' + beneficiario + '</a> per il progetto "' + progetto + '".\n\n' +
                            (foto ? '<br><br><img src="' + foto + '" width="300"><br><br>' : '') +
                            'Grazie della tua partecipazione.\n\n' +
                            'Micro Sol';
                        mailInput.value = testo;
                    }

                    function aggiornaMailDaSelezione() {
                        var select = document.querySelector('select[name="id_new_progetto"]');
                        if (select && select.options.length) {
                            var option = select.options[select.selectedIndex];
                            aggiornaMailNuovoPrestito(
                                option.getAttribute('data-beneficiario') || '',
                                option.getAttribute('data-progetto') || '',
                                option.getAttribute('data-foto') || '',
                                option.value
                            );
                        }
                    }

                    document.addEventListener('DOMContentLoaded', function () {
                        var select = document.querySelector('select[name="id_new_progetto"]');
                        if (select && select.options.length) { mostraFotoProgetto(select); }

                        ['nome', 'cognome', 'importo'].forEach(function (id) {
                            var input = document.getElementById(id);
                            if (input) {
                                input.addEventListener('input', aggiornaMailDaSelezione);
                                input.addEventListener('change', aggiornaMailDaSelezione);
                            }
                        });

                        if (select) {
                            select.addEventListener('change', function () {
                                mostraFotoProgetto(this);
                            });
                        }
                    });
                    </script>

                    <div class="form-group">
                        <label for="importo">Importo</label>
                        <input type="number" name="importo" class="form-control" id="importo" min="0.01" step="0.01" required>
                    </div>

                    <div class="form-group" >
                    <label for="mod_pagamento">Seleziona la modalit&agrave; di pagamento</label>
                        <select name="mod_pagamento" class="form-control">
                            <option value="0">contante</option>   
                            <option value="1">paypal</option>>
                            <option value="1">carta credito</option>
                            <option value="2">bonifico bancario</option>
							<option value="3">portafoglio</option>
                        </select>    
                    </div>

                    <div class="form-group" >
                        <label for="mailinviaflag">Avvisa via mail</label>
                        <input type="checkbox" name="mailinviaflag" value='SI'>
                    </div>

                    <div class="form-group" >
                        <label for="mailsostenitore">Indirizzo Mail Sostenitore</label>
                        <input type="text" name="mailsostenitore" class="form-control" id="mailsostenitore" value="">
                    </div>

                    <div class="form-group" >
                        <label for="mailoggetto">Oggetto mail</label>
                        <input type="text" name="mailoggetto" class="form-control" id="mailoggetto" value="Micro Sol: Nuovo prestito">
                    </div>

                    <div class="form-group" >
                        <label for="mailcontent">Testo mail</label>
                        <textarea name="mailcontent" class="form-control" id="mailcontent" rows="6">Ciao,

<br>abbiamo effettuato un nuovo prestito di 0 euro a favore di<br>  <br>per il progetto "".
<br>
<img src="" width="300"><br><br>
<b>Grazie della tua partecipazione.</b>
<br><br>

Micro Sol Ets</textarea>
                    </div>

                    <div class="form-group" >
                        <button type="submit" class="btn btn-primary">Invio</button>
                    </div>
                </form>
            </div>
            <div class="<?php echo $classcol_3 ?>" >      
            </div>
        </div>
    <?php } ?>
    <!-- Fine Maschera inserimento nuovo prestito -->    

    

    
    
    <div class="row">
        <div class="<?php echo $classcol_1 ?>" >              
        </div>

        <div class="<?php echo $classcol_2 ?>">
            <br>
            <input type="button" value='Torna alla lista' onclick='document.dati.myoption.value="LM"; document.dati.submit();'>
        </div>
       <div class="<?php echo $classcol_3 ?>" >      
       </div>
    </div>
</div>
<script>
    
$(document).ready(function(){
    $('[data-toggle="tooltip"]').tooltip(); 
    $('[data-toggle="popover"]').popover(); 
});


function ricarica (tipo, id_prestito, id_portafoglio) {
    document.dati.myoption.value=tipo;
    document.dati.id_prestito.value=id_prestito;
    document.dati.id_portafoglio.value=id_portafoglio; 
    document.dati.submit();
 };
 

var prestiti=<?php echo json_encode($prestiti); ?>;
var pagato=[];
var mod_pag=[];
var reso=[];
var mod_reso=[];


var stato_progetto= [];
  stato_progetto[0] = 'Finanziabile';
  stato_progetto[1] = 'Finanziato/In corso';
  stato_progetto[2] = 'Rimborsato';
  stato_progetto[3] = 'Rimborsato Parzialmente';
  stato_progetto[4] = 'In ritardo';
  stato_progetto[5] = 'Default';


pagato[0] = {'short':'<p class="bg-danger">inserito</p>', 'long':'Prestito inserito ma non ancora validato e confermato da Microsol'};
pagato[1] = {'short':'<p class="bg-success">pagato</p>', 'long':'Prestito validato e confermato da Microsol'};

mod_pag[0] = {'short':'Contanti', 'long':'Importo &egrave stato prestato in contanti'};
mod_pag[1] = {'short':'Carte', 'long':'Importo &egrave stato prestato tramite paypal/carte'};
mod_pag[2] = {'short':'Bonifico', 'long':'Importo &egrave stato prestato tramite bonifico'};
mod_pag[3] = {'short':'Portafoglio', 'long':'Importo prestato &egrave stato prelevato dal tuo portafoglio microsol'};
mod_pag[4] = {'short':'Assegno', 'long':'Importo &egrave stato prestato tramite assegno'};
mod_pag[5] = {'short':'Da progetto', 'long':'Importo prestato &egrave stato rigirato da un altro progetto'};

reso[0] = {'short':'<p class="bg-danger">In corso</p>', 'long':'Importo ancora assegnato al pogetto'};
reso[1] = {'short':'<p class="bg-success">A portafoglio</p>', 'long':'Importo resitituito sul tuo portafoglio'};
reso[2] = {'short':'<p class="bg-success">Riprestato</p>', 'long':'Importo riasseganto ad altro progetto'};

mod_reso[0] = {'short':'Riprestare', 'long':'Riprestare automaticamente ad un nuovo progetto'};
mod_reso[1] = {'short':'Restituire', 'long':'Restituire sul proprio portafoglio'};   

/**  inizio tabella prestiti **/
$('#mytabellaprestitiadmin').DataTable( {
    data: prestiti,
    lengthMenu: [ 10, 15, 25, 50,75,100,125,150,200,250,300], 
    order: [],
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
        { data: 'data_prestito_ita',
            "render": function ( data, type, full, meta ) {
             return '<p class="text-hide">'+full.data_o_prestito_ita+'</p>'+data;
        }},
        { data: 'anomedi',
            "render": function ( data, type, full, meta ) {
             return data+' '+full.acognomedi;
        }},
        { data: 'importo_prestato', type:"num"},
          { data: 'importo_reso', type:"num"},
        { data: 'progetto'},
        { data: 'richiedente'},
        { data: 'data_prevista_restituzione', 
            "render": function ( data, type, full, meta ) {
            var result;
            if (data == null) { return ' ' };
            result = data.split("/"); 
            return '<p class="text-hide">'+result[2]+result[1]+result[0]+'</p>'+data;
        }},   
        
        { data: 'id_prestito',
            "render": function ( data, type, full, meta ) {
            if (full.stato_progetto === null) {
                return 'non definito';
            }
            return stato_progetto[full.stato_progetto];    
        }},
            
        { data: 'aggiornamento'},
        
        { data: 'pagato',
            "render": function ( data, type, full, meta ) {
            var testo='<a href="javascript:ricarica(\'P\',\''+full.id_prestito+'\',\'\')" >'+pagato[data].short+'</a>';    
            return testo;
        }},
        { data: 'data_pagamento',
            "render": function ( data, type, full, meta ) {
             if (data == null) { data=''; }    
             return '<p class="text-hide">'+full.data_o_pagamento+'</p>'+data;
        }},
        { data: 'mod_pagamento', 
            "render": function ( data, type, full, meta ) {
            var testo='<a href="#" data-toggle="tooltip" title="'+mod_pag[data].long+'">'+mod_pag[data].short+'</a>';    
            return testo;
        }},
        { data: 'restituito' , 
            "render": function ( data, type, full, meta ) {
            var testo='<a href="javascript:alert(\'Prestito gi&agrave; restituito\')"';
        
            if (data == 0) {
                /* Restituire di default a progetto valore =0 */
               testo='<a href="javascript:ricarica(\'RESO_PROGETTO\',\''+full.id_prestito+'\',\''+full.id_portafoglio+'\')"'; 
               if (full.mod_restituzione == '1') { 
                    /* Restituire sul portafoglio valore =1 */
                    testo='<a href="javascript:ricarica(\'RESO_PORTAFOGLIO\',\''+full.id_prestito+'\',\''+full.id_portafoglio+'\')"';    
                }
            }
            return testo+'">'+reso[data].short+'</a>';
        }},
        { data: 'id_prestito',
            "render": function ( data, type, full, meta ) {
            if (full.data_restituzione === null) {
                return 'non definito';
            }
            return '<p class="text-hide">'+full.data_o_restituzione+'</p>'+full.data_restituzione;
        }},
        { data: 'id_prestito',
            "render": function ( data, type, full, meta ) {
            if (full.mod_restituzione === null) {
                return 'non definito';
            }
            return '<a href="#" data-toggle="tooltip" title="'+mod_reso[full.mod_restituzione].long+'">'+mod_reso[full.mod_restituzione].short+'</a>';

        }}
    ]   

} );
      
 </script>
 
<?php get_footer(); ?>