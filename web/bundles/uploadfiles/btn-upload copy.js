var xhrConvert;

//Declaring the ajax on submit function
$(document).ready(function () {
    var buttonConfirm = document.getElementById('btnConferma');

    $(buttonConfirm).on('click', function (e) {
        // Interrompi il submit del modulo
        e.preventDefault();
        e.stopPropagation();

        $('#btnConferma').prop('disabled', true);
        $('#btnConferma').addClass('disabled');
        
        $('#btnConferma').html(yiiGlobal.spinner);
        $('#btnConferma').attr('aria-disabled', true);
        $('#btnConferma').attr('disabled', true);
        $('#btnConferma').attr('aria-busy', true);
        $('#btnConferma').attr('aria-pressed', true);
        $('#btnConferma').attr('aria-expanded', false);
        $('#btnConferma').attr('aria-hidden', true);

        var uploadform = $('#form-upload'); // Usa jQuery per compatibilità con Yii2

        uploadform.yiiActiveForm('validate', true); 
        setTimeout(function () {
            var hasError = uploadform.find('.is-invalid').length > 0;
            console.warn('hasError', hasError);

            if (!hasError) {
                uploadform.submit();
            } else {
                $('#btnConferma').prop('disabled', false);
                $('#btnConferma').removeClass('disabled');
                
                $('#btnConferma').html(yiiBigFiles.textConfirm);
                $('#btnConferma').attr('aria-disabled', false);
                $('#btnConferma').attr('disabled', false);
                $('#btnConferma').attr('aria-busy', false);
                $('#btnConferma').attr('aria-pressed', false);
                $('#btnConferma').attr('aria-expanded', true);
                $('#btnConferma').attr('aria-hidden', false);
            }

        }, 1500); // Attendi 300ms per la validazione
    });
    
    // Aggiungi un gestore per l'evento submit del modulo
    // $(buttonConfirm).on('click', function (e) {
    //     // Interrompi il submit del modulo
    //     e.preventDefault();
    //     e.stopPropagation();
        
    //     // var uploadform = document.getElementById('form-upload');
    //     var uploadform = $('#form-upload'); // Usa jQuery per compatibilità con Yii2

    //     // Validazione Yii2 manuale
    //     uploadform.yiiActiveForm('validate', true); 

    //     // Attendi che Yii2 completi la validazione
    //     setTimeout(function () {
    //         // Controlla se ci sono errori
    //         var hasError = uploadform.find('.is-invalid').length > 0;

    //         console.warn('hasError', hasError);

    //         if (!hasError) {
    //             var progress = $('.progress-bar');
    //             var progressCon = $('#progress');

    //             $('#btnConferma').hide();

    //             var uploadJsForm = document.getElementById('form-upload');

    //             $.ajax({
    //                 type: "POST",
    //                 url: yiiBigFiles.urlLoadfile,
    //                 data: new FormData(uploadJsForm),
    //                 cache: false,
    //                 contentType: false,
    //                 processData: false,
    //                 beforeSend: () => {
    //                     console.log('Processing...');
    //                     $(progressCon).slideDown();
    //                 },
    //                 xhr: function () {
    //                     var xhr = new window.XMLHttpRequest();
    //                     xhr.upload.addEventListener("progress", function (evt) {
    //                         if (evt.lengthComputable) {
    //                             var percentComplete = (evt.loaded / evt.total) * 100;
    //                             console.log(percentComplete);
    //                             //Do something with upload progress here
    //                             $(progress).attr("aria-valuenow", percentComplete.toFixed(0));
    //                             $(progress).width(percentComplete.toFixed(0) + '%');
    //                             $(progress).text('Uploading (' + percentComplete.toFixed(2) + '%)');
    //                         }
    //                     }, false);
    //                     return xhr;
    //                 },
    //                 success: function (response) {
    //                     // $('#btnConferma').show();
    //                     console.log(response);

    //                     if (response.success == true){
    //                         $(progress).text('Uploaded (100%)');
    //                         $(progress).addClass('bg-success');

    //                         // var href = yiiBigFiles.redirectUrl;
                            
    //                         window.location.href = yiiBigFiles.redirectUrl;
    //                         return true;
                            
    //                     } else {
                            
    //                         console.log('error', response);
                            
    //                         setTimeout(() => {
    //                             $(progressCon).fadeOut(() => {
    //                                 $(progress).removeClass('bg-success');
    //                                 $(progress).addClass('bg-primary');
    //                                 $(progress).attr("aria-valuenow", '0');
    //                                 $(progress).width('0%');
    //                                 $(progress).text('Uploading (0%)');
    //                             });
    //                             $('#btnConferma').show();
    //                             window.location.href = window.location.href;
                                
    //                             return false;
    //                         }, 3000);

    //                     }
                        
    //                 },
    //                 error: function (jqXHR, textStatus, errorThrown) {
    //                     console.error('Errore durante l\'upload del file:', errorThrown);
    //                     $('#btnConferma').show();
    //                     e.preventDefault();
    //                     e.stopPropagation();
    //                     return false;
    //                     // $(progress).text('Not Uploaded.');
    //                     // $(progress).removeClass('bg-success');
    //                     // $(progress).addClass('bg-danger');
    //                 }
    //             });
    //         }
    //     }, 1500); // Attendi 300ms per la validazione
    // });
});

// function imagepreview_upload(event) {
//     var reader = new FileReader();
//     var bigFileField = $(yiiBigFiles.imageFieldPreview); //document.getElementById('uploadimage2');

//     reader.onload = function () {
//         if (reader.readyState == 2) {
//             bigFileField.src = reader.result;
//             // console.log(reader.result);
//         }
//     }
//     reader.readAsDataURL(event.target.files[0]);
// }

