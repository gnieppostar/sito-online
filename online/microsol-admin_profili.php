<?php
/*
Template Name: microsol-admin_profili
Theme URI:
Description: Gestisce i profili dei prestatori
Version: 1.0
Author: EP
Author URI:
Tags:
*/
get_header();

# Private functions
function get_and_escape($myvar) {
    return filter_input(INPUT_POST, $myvar);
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
$myerror='';
$sqlstr='';
$myquery='';
$myprofili='';
$myutentiwp='';
$myoption=filter_input(INPUT_POST, 'myoption');
$myoption=($myoption != null ? $myoption : 'LU');
$id_progetto=filter_input(INPUT_POST, 'id_progetto');
$id_portafoglio=filter_input(INPUT_POST, 'id_portafoglio');
$success=false;
$myoption1=filter_input(INPUT_GET, 'myoption1');



 if (filter_input(INPUT_POST, 'mailinviaflag') === 'SI') {
        ep_user_mail(filter_input(INPUT_POST, 'mailsostenitore'), filter_input(INPUT_POST, 'mailcontent'));
      }




if ( $myoption === 'VP') {
# Seleziona prestiti
    if ( !get_prestiti ($prestiti, $myquery, $myerror,false, $id_portafoglio)) {
        microsol_error ($myerror);
    }
}

# New Page bootsrap and angular
$msg_modifica_ok='';
# Modifica profilo utente che eiste se esiste utente wordpress
if ( $myoption === 'MU') {
    if ( $id_portafoglio ) {
        $ricarica = get_and_escape('valcaricato');
        $sqlstr = $wpdb->prepare(
            'UPDATE micro_portafoglio SET
                nome = %s,
                cognome = %s,
                valcaricato = valcaricato + %f
             WHERE id_portafoglio = %d',
            get_and_escape('nome'),
            get_and_escape('cognome'),
            $ricarica,
            $id_portafoglio
        );
    }
    $myresult = $wpdb->query($sqlstr);
    if ($wpdb->last_error) {
        microsol_error ($wpdb->last_error);
    }

    $sqlstr = $wpdb->prepare(
        'UPDATE micro_portafoglio SET totale_inserito = totale_inserito + %f
         WHERE id_portafoglio = %d',
        $ricarica,
        $id_portafoglio
    );
    $myresult = $wpdb->query($sqlstr);
    if ($wpdb->last_error) {
        microsol_error ($wpdb->last_error);
    }
    $success = 'Profilo utente  modificato';
    $myoption='LU';
}
#ALTER TABLE `micro_portafoglio` ADD `totale_inserito`  INT(11) UNSIGNED NOT NULL DEFAULT '0' AFTER `valcaricato`;
# Inserisci Utente
if ( $myoption === 'IU') {
    $sqlstr = 'INSERT INTO micro_portafoglio (wp_iduser, nome, cognome, valcaricato, totale_inserito) VALUES ';
    $sqlstr .= '("'.filter_input(INPUT_POST, 'idutente_wordpress').'",  "'.get_and_escape('nome').'", "'.get_and_escape('cognome').'", "'.get_and_escape('valcaricato').'", "'.get_and_escape('totale_inserito').'")';
    $myresult = $wpdb->get_results($sqlstr);
    if ($wpdb->last_error) {
        microsol_error ($wpdb->last_error);
    }
    $id_portafoglio = $wpdb->insert_id;
    $success = 'Profilo utente inserito';
    $myoption='LU';
}

# Recupero Utenti WP
if ( $myoption === 'NU') {
    $myquery  = 'SELECT wp_users.id, wp_users.user_login, wp_users.user_email ';
    $myquery .= 'FROM wp_users LEFT JOIN micro_portafoglio ON wp_users.id = micro_portafoglio.wp_iduser ';
    $myquery .= 'WHERE micro_portafoglio.wp_iduser IS NULL';
    $myutentiwp = $wpdb->get_results($myquery);
    if ($wpdb->last_error) {
        microsol_error ($wpdb->last_error);
    }
}

# recupero potafoglio degli utenti
if ( $myoption != 'NU') {
    $myquery = 'UPDATE micro_portafoglio p SET totale_inserito = GREATEST(
        COALESCE(p.totale_inserito, 0),
        COALESCE(p.valcaricato, 0)
        + COALESCE((SELECT SUM(c.importo_prestato) FROM micro_prestito c WHERE c.id_portafoglio=p.id_portafoglio), 0)
        - COALESCE((SELECT SUM(c.importo_reso) FROM micro_prestito c WHERE c.id_portafoglio=p.id_portafoglio), 0)
    )';
    $wpdb->query($myquery);
    if ($wpdb->last_error) {
        microsol_error ($wpdb->last_error);
    }

    $myquery = 'SELECT *, ';
    $myquery .= '(SELECT user_email FROM wp_users WHERE id=wp_iduser) as user_mail, ';
    $myquery .= '(SELECT user_nicename FROM wp_users WHERE id=wp_iduser) as wp_user, ';
    $myquery .= '(SELECT display_name FROM wp_users WHERE id=wp_iduser) as display_name, ';
    $myquery .= '(SELECT CONCAT(DATE_FORMAT(MIN(DISTINCT(data_restituzione_prestito)),"%d/%m/%Y")," da ", b.progetto) as data FROM micro_progetto b, micro_prestito c WHERE c.id_progetto=b.id_progetto AND c.id_portafoglio=a.id_portafoglio AND c.restituito=0) as prima_restituzione ';
    $myquery .= 'FROM micro_portafoglio a';
    if ( $id_portafoglio ) {
        $myquery .= ' WHERE id_portafoglio="'.$id_portafoglio.'"';
    }
    $prestatori = $wpdb->get_results($myquery);
    if ($wpdb->last_error) {
        microsol_error ($wpdb->last_error);
    }
}

echo '<br><br>';

if ($debug) {
    echo 'Inizio Debug ----------<br>';
    echo 'option="'.$myoption.'" <br>';
    echo 'errore="'.$myerror.'" <br>';
    echo 'sqlstr="'.$sqlstr.'" <br>';
    echo 'myquery="'.$myquery.'" <br>';
    echo 'Fine Debug ----------<br>';
}

# View
$classcol_1='col-xs-0 col-sm-0 col-md-1 col-lg-1';
$classcol_2='col-xs-12 col-sm-12 col-md-10 col-lg-10';
$classcol_3='col-xs-0 col-sm-0 col-md-1 col-lg-1';
?>

<form name="dati" id="dati" action="<?php echo site_url() ?>/microsol-admin_profili" method="POST">
    <input type="hidden" name="myoption" value=""/>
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
                <li role="presentation" class="active"> <a href="javascript:document.dati.myoption.value='LU'; document.dati.submit();">Lista Utenti</a></li>
                <li role="presentation" class=''><a href="<?php echo site_url() ?>/microsol-admin_prestiti">Lista Prestiti</a></li>
            </ul>
        </div>
        <div class="<?php echo $classcol_3 ?>" >
        </div>
    </div>

<!-- Visualizza Lista portafogli -->
<?php if ($myoption === 'LU') { ?>
    <div class="row">
         <div class="<?php echo $classcol_1 ?>">
        </div>
        <div class="<?php echo $classcol_2 ?>">
            <h1>Pannello Gestione Utenti Microsol</h1>
            <input type="button" value='Nuovo Utente' onclick='document.dati.myoption.value="NU"; document.dati.submit();'>
            <br>
        </div>
        <div class="<?php echo $classcol_3 ?>" >
        </div>
    </div>
    <?php if ($success) { ?>
    <br>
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
     <br>

    <div class="row">
         <div class="<?php echo $classcol_1 ?>" >
        </div>
          <div class="<?php echo $classcol_2 ?>">
                <table id="mytabellautenti" class="table table-striped table-bordered" data-page-length='300' cellspacing="0" width="100%">
                <thead>
                    <tr class="success">
                    <th><h6>Utente WP</h6></th>
                    <th><h6>E-mail</h6></th>
                    <th><h6>Nome</h6></th>
                    <th><h6>Cognome</h6></th>
                    <th><h6>Importo nel portafoglio</h6></th>
                    <th><h6>Importo totale finanziato</h6></th>
                    <th><h6>Prima restituzione</h6></th>
                    <th><h6>Modifica</h6></th>
                    <th><h6>Prestiti</h6></th>
                    </tr>
                </thead>
                <tbody>
                </tbody>
               </table>
        </div>
        <div class="<?php echo $classcol_3 ?>" >
        </div>
    </div>


    <script>
    function ricarica (tipo, id_portafoglio) {
            document.dati.id_portafoglio.value=id_portafoglio;
            if (tipo == 'LM') {
                document.dati.action="<?php echo site_url() ?>/microsol-admin_prestiti";
            }
            document.dati.myoption.value=tipo;
            document.dati.submit();
    };





    /** inizio tabella sostenitori **/
    var sostenitori=<?php echo json_encode($prestatori).";\n"; ?>;
    $('#mytabellautenti').DataTable( {
    data: sostenitori,
    lengthMenu: [ 10, 300, 50, 100,  1000 ],
    order: [4, "desc"],
    language: {
        "decimal":        ",",
		"emptyTable":     "Nessun profilo trovato",
		"infoEmpty":      "Trovati 0 di 0 su 0 profilo",
		"infoPostFix":    "",
		"thousands":      ".",
		"loadingRecords": "In carica...",
		"processing":     "In elaborazione ...",
		"info": "Profili _MAX_ - Mostra _PAGE_ pagina di _PAGES_",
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
        { data: 'wp_user'},

         { data: 'user_mail',
          "render": function ( data, type, full, meta ) {
           var testo='<a href=" <?php echo site_url() ?>/microsol-admin_profili?myoption1=mail_giacenza&user_mail='+data+'&importo_giacente='+full.valcaricato+'&nome='+full.nome+'"> '+data+' </a>' ;
            return testo;
          }},


        { data: 'nome'},
        { data: 'cognome'},
        { data: 'valcaricato'},
        { data: 'totale_inserito'},
        { data: 'prima_restituzione',
          "render": function ( data, type, full, meta ) {
            var result;
            if (data ==  null) { data=''; return data };
            result = data.substr(0, 9);
            result = result.split("/");
            return '<p class="text-hide">'+result[2]+result[1]+result[0]+'</p>'+data;
        }},
        { data: 'id_portafoglio',
            "render": function ( data, type, full, meta ) {
             return '<image src="<?php echo get_template_directory_uri()?>/img/edit.jpg" onClick="ricarica(\'VU\',\''+data+'\');" height="20" width="20"/>  ';
        }},
        { data: 'id_portafoglio',
            "render": function ( data, type, full, meta ) {
             return '<image src="<?php echo get_template_directory_uri()?>/img/mani.jpg" onClick="ricarica(\'LM\',\''+data+'\');" height="20" width="20"/>';
        }}
    ]

} );

 </script>
<?php } ?>
<!-- Fine visualizza Lista portafogli -->


 <!-- colonna Visualizza maschera per inserire e modificare il portafoglio -->
<?php if ($myoption === 'VU' || $myoption === 'NU') { ?>

    <div class="row">
         <div class="<?php echo $classcol_1 ?>">
        </div>
        <div class="<?php echo $classcol_2 ?>">
            <h1>Pannello <?php echo ($myoption === 'VU'?'modifica':'inserisci nuovo') ?> profilo</h1>
            <br>
        </div>
        <div class="<?php echo $classcol_3 ?>" >
        </div>
    </div>

    <div class="row">
         <div class="<?php echo $classcol_1 ?>" >
        </div>
        <div class="<?php echo $classcol_2 ?>" >
        <form name="datiu" id="datiu" action="" method="POST">
            <input type="hidden" name="myoption" value="<?php echo ($myoption === 'VU' ? 'MU': 'IU') ?>"/>
            <input type="hidden" name="id_portafoglio" value="<?php echo $prestatori[0]->id_portafoglio ?>"/>
            <div class="form-group" >
            <label for="nome">Nome</label>
                    <input type="text" name="nome" class="form-control" id="nome" placeholder="Nome prestatore obbligatorio"  mytype='required;text' onchange="epvalidata_input(this);" value="<?php echo $prestatori[0]->nome ?>">
                    <span class="glyphicon glyphicon-ok form-control-feedback sr-only"></span>
            </div>

            <div class="form-group" >
            <label for="cognome">Cognome</label>
                    <input type="text" name="cognome" class="form-control" id="cognome" placeholder="Cognome prestatore obbligatorio" mytype='required;text' onchange="epvalidata_input(this);" value="<?php echo $prestatori[0]->cognome ?>">
                    <span class="glyphicon glyphicon-ok form-control-feedback sr-only"></span>
            </div>

            <div class="form-group" >
            <label for="valcaricato">Importo da aggiungere al portafoglio</label>
                    <input type="text" name="valcaricato" class="form-control" id="valcaricato" placeholder="Valore da caricare numerico" mytype='notrequired;number' onchange="epvalidata_input(this);" value="<?php echo $prestatori[0]->valcaricato ?>">
                    <span class="glyphicon glyphicon-ok form-control-feedback sr-only"></span>
            </div>


            <div class="form-group" >
            <label for="totale_inserito">Totale versato a Micro Sol</label>
                    <input type="text" name="totale_inserito" class="form-control" id="totale_inserito" placeholder="Valore da caricare numerico" mytype='notrequired;number' onchange="epvalidata_input(this); " value="<?php echo $prestatori[0]->totale_inserito ?>">
                    <span class="glyphicon glyphicon-ok form-control-feedback sr-only"></span>
            </div>

            <?php  if ( $myoption === 'NU') { ?>
            <div class="form-group" >
            <label for="idutente_wordpress">Utente Wordpress</label>
                <select name="idutente_wordpress" class="form-control">
               <?php foreach( $myutentiwp as $row ) { ?>
                    <option  value="<?php echo$row->id ?>"> <?php echo $row->user_login.'-'.$row->user_email ?></option>
                <?php } ?>
                </select>
            </div>
            <?php }?>

            <input type="button" value="<?php echo ($myoption === 'VU'?'Modifica profilo':'Inserisci nuovo profilo') ?>" onclick='epvalida_form(document.datiu);'>
            <input type="button" value='Torna alla lista' onclick='document.datiu.myoption.value="LU"; submit();'>
        </form>
    </div>
    <div class="<?php echo $classcol_3 ?>" >
    </div>
    </div>
 <?php } ?>
  <!-- Fine colonna Visualizza maschera per inserire e modificare il portafoglio -->



     <!-- Colonna Visualizza mail giacenza-->


    <?php if ($myoption1 === 'mail_giacenza') {  ?>
        <div class="row">
            <div class="<?php echo $classcol_1 ?>" >
            </div>
            <div class="<?php echo $classcol_2 ?>" >
                <h1>Avviso giacenza </h1>
            </div>
            <div class="<?php echo $classcol_3 ?>" >
          </div>
        </div>

        <form name="formsegnala" id="dati" action="<?php echo site_url() ?>/microsol-admin_profili" method="POST">

               <input type='hidden' name='mailinviaflag' value="SI">


        <div class="row">
            <div class="<?php echo $classcol_1 ?>" >
            </div>
            <div  class="<?php echo $classcol_2 ?>">
                <table>


                    <tr>
                        <td>Indirizzo Mail Sostenitore</td><td><input type="text" name="mailsostenitore" size='50' value='<?php echo filter_input(INPUT_GET, 'user_mail') ?>'></td>
                    </tr>

                    <br>

                     <tr>
                        <td>Testo</td>
                         <td><input type="text" size='150' height ='130' name="mailcontent" value='Ciao <?php echo filter_input(INPUT_GET, 'nome') ?>,
						 <br>tutto bene?  <br> Hai <?php echo filter_input(INPUT_GET, 'importo_giacente') ?> euro di rimborsi disponibili
						 provenienti da restituzioni di microcredito. <br>
						 Ci sono delle richieste in corso a cui potresti dare un importante contributo. <br><br>
						  <img src="https://microsol-onlus.org/wp-content/uploads/2021/07/Dorothy-Phiri-2-6-e1627456465179.jpg"  width="400" > <br>

						 <br> Puoi accedere al tuo account per gestirli su  https://microsol-onlus.org/microsol-login/    oppure
							 impostare il prestito automatico dalla area personale in modo che pensiamo noi ad assegnare le restituzioni.
							<br><br>
						 <img src="https://microsol-onlus.org/wp-content/uploads/2021/05/Francisco-Vasquez-Fortin.jpg"  width="400" > <br>
						 <br>  Piccoli gesti per grandi storie.<br>
						 Grazie! '></td>

                    </tr>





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
    <!-- Fine Colonna Visualizza mail giacenza -->




</div>










<?php get_footer(); ?>
