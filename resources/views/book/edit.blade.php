<?php
    // Pre-loading the code values for performance
    $field_arr=array();
    \vwmldbm\code\get_field_name_all('book',$field_arr);

    $field_arr2=array();
    \vwmldbm\code\get_field_name_all('book_copy',$field_arr2);

    $c_rstatus_arr=array();
    \vwmldbm\code\get_code_name_all($c_rstatus_arr,'code_c_rstatus');

    $IMG_WIDTH =600; // cover photo image resolution

    $post_max_size=\wlibrary\code\post_max_size('bytes');
    $upload_max_filesize=\wlibrary\code\upload_max_filesize('bytes');
    $max_file_uploads=\wlibrary\code\max_file_uploads();

    $ADM_FILE_SIZE_LIMIT=250000000; // default is 110MB
    if($post_max_size>$ADM_FILE_SIZE_LIMIT) {
		$post_max_size=$ADM_FILE_SIZE_LIMIT;
		$upload_max_filesize=$ADM_FILE_SIZE_LIMIT;		
	}
    
    $MAX_FSIZE=$upload_max_filesize;  // set this to limit size
    $num_already_files=0; // global variable for checking number of already uploaded files
  
    $perm['R'] ='Y'; // Read permission
    $perm['M'] ='Y'; // Modificiation permission
    $perm['D'] ='Y'; // Delete permission
    $isAdmin = Auth::check() && Auth::user()->isAdmin();
    $quotaBytes = Auth::user()->bookDiskQuotaBytes();
    $usedBytes = $isAdmin ? null : \App\Services\BookStorageQuota::usedBytes(Auth::user());
	
?>

@extends('layouts.root')
@section('content')
    @php
        $jsonFieldText = static function ($value) {
            if (is_array($value) || is_object($value)) {
                return json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
            }
            return is_scalar($value) ? (string) $value : '';
        };
        $storedMeta = $bookTextMeta ? $bookTextMeta->getRawOriginal('meta') : null;
        $decodedMeta = is_string($storedMeta) ? json_decode($storedMeta) : null;
        // Support both legacy double-encoded strings and correctly stored JSON.
        $metaInfoText = is_string($decodedMeta) ? $decodedMeta : ($storedMeta ?? '');
    @endphp
    <script>
        function validateBookJson() {
            const fields = ['auto_toc', 'meta_data', 'pdf_text', 'meta_info'];
            for (const id of fields) {
                const field = document.getElementById(id);
                if (!field) continue;
                field.classList.remove('is-invalid');
                const feedback = document.getElementById(id + '_json_error');
                feedback.textContent = '';
                if (!field.value.trim()) continue;
                try {
                    JSON.parse(field.value);
                } catch (error) {
                    field.classList.add('is-invalid');
                    feedback.textContent = @json(__('Invalid JSON. Check for trailing commas, missing quotes or brackets.')) + ' ' + error.message;
                    field.focus();
                    field.scrollIntoView({block: 'center'});
                    return false;
                }
            }
            return true;
        }
        document.addEventListener('DOMContentLoaded', function () {
            document.getElementById('pform').addEventListener('submit', function (event) {
                if (!validateBookJson()) event.preventDefault();
            });
        });
    </script>


<!-- pdf.js -->
    <!-- i18n (optional, used by the viewer UI) -->
    <link rel="resource" type="application/l10n"
        href="<?= session('app.url') ?>/lib/pdf.js/web/locale/locale.properties">

    <!-- Core library (v2.x UMD build) -->
    <script src="<?= session('app.url') ?>/lib/pdf.js/build/pdf.js"></script>

    <script>
    // pdf.js v2.x exposes itself here; create the familiar alias:
    window.pdfjsLib = window['pdfjs-dist/build/pdf'] || window.pdfjsLib || window.PDFJS;

    if (!window.pdfjsLib) {
        console.error('pdf.js failed to load: check the path to build/pdf.js');
    } else {
        // Point the worker to your local copy (must be same-origin)
        pdfjsLib.GlobalWorkerOptions.workerSrc =
        "<?= session('app.url') ?>/lib/pdf.js/build/pdf.worker.js";
    }
    </script>
    <script src="<?= session('app.url') ?>/lib/pdf.js/web/viewer.js"></script>
<!-- end pdf.js -->

<script src="{{ auto_asset('/lib/jquery/jquery.form.min.js') }}"></script>
<script src="{{ auto_asset('/lib/ckeditor_4.22.1Full/ckeditor.js') }}"></script>
<script>
    $(document).ready(function() {
        CKEDITOR.replace( 'desc',{
            customConfig: '{{config('app.url')}}/lib/ckeditor_4.22.1Full/config_gen.js?nocache=<?=time()?>'
        });
    });
</script>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-12 col-lg-12">
            <div class="card">
                <div class="card-header">{{ __('Edit Book') }}
                    &nbsp; <img style='cursor:pointer;' src="{{config('app.url','/mindbridger')}}/image/button/doc2.png" class="zoom" onClick="window.location='{{config('app.url','/mindbridger')."/book/".$book->id}}'">
                </div>
                <div class="card-body">
                    <form method="POST" name='editForm' id='pform' action="{{config('app.url','/mindbridger')."/book/".$book->id}}" enctype="multipart/form-data">
                        @csrf 
                        <input type='hidden' name='_method' value='PUT'>
                        <input type='hidden' name="progress_up_flag">                   
                        <input type='hidden' name="id" value='{{$book->id}}'>                   
                        <input type='hidden' name="del_file">                   
                        <div class="form-group row">
                            <label for="title" class="col-md-3 col-form-label text-md-right">{{ __("Title") }}</label>

                            <div class="col-md-7">
                                <input id="title" type="text" class="form-control @error('title') is-invalid @enderror" name="title" value="{{ $book->title }}" required autocomplete="{{ old('title') }}" autofocus>
                                @error('title')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="author" class="col-md-3 col-form-label text-md-right">{{ __("Author") }}</label>

                            <div class="col-md-7">
                                <input id="author" type="text" class="form-control @error('author') is-invalid @enderror" name="author" value="{{ $book->author }}" autocomplete="{{ old('author') }}" autofocus>

                                @error('author')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                         <div class="form-group row">
                             <label for="creator" class="col-md-3 col-form-label text-md-right">{{ __('Creator') }}</label>
                             <div class="col-md-7">
                                 <input id="creator" type="text" class="form-control" value="{{ $creatorDisplayName ?? '' }}" readonly>
                                 <small class="form-text text-muted">{{ __('Assigned to the original uploader; cannot be changed.') }}</small>
                             </div>
                         </div>

                        <div class="form-group row">
                            <label for="rtype" class="col-md-3 col-form-label text-md-right">{{ __("Resource Type") }}</label>

                            <div class="col-md-7">
                                <?PHP
                                     echo \vwmldbm\code\print_code('code_c_rtype',$book->c_rtype,'c_rtype',null,null,null,null,null,"class='form-control'");
                                ?>
                                @error('rtype')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>
                    
                    @if(\vwmldbm\code\is_code_usable('code_c_genre'))
                        <div class="form-group row">
                            <label for="code_c_genre" class="col-md-3 col-form-label text-md-right">{{ __("Genre") }}</label>

                            <div class="col-md-7">
                                <?PHP                                  
                                    echo \vwmldbm\code\print_code('code_c_genre',$book->c_genre,'c_genre',null,null,null,null,null,"class='form-control'");
                                ?>
                                @error('genre')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>
                    @endif

                    @if(\vwmldbm\code\is_code_usable('code_c_grade'))    
                        <div class="form-group row">
                            <label for="code_c_grade" class="col-md-3 col-form-label text-md-right">{{ __("Grade") }}</label>

                            <div class="col-md-7">
                                <?PHP                                 
                                    echo \vwmldbm\code\print_code('code_c_grade',$book->c_grade,'c_grade',null,null,null,null,null,"class='form-control'");
                                ?>
                                @error('c_grade')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>
                    @endif

                    @if(\vwmldbm\code\is_code_usable('code_c_category'))
                        <div class="form-group row">
                            <label for="code_c_category" class="col-md-3 col-form-label text-md-right">{{ __("Category") }}</label>

                            <div class="col-md-7">
                                <?PHP                                  
                                    echo \vwmldbm\code\print_code('code_c_category',$book->c_category,'c_category',null,null,null,null,null,"class='form-control'");
                                ?>
                                @error('c_category')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>
                    @endif
                    
                    @if(\vwmldbm\code\is_code_usable('code_c_category2'))
                        <div class="form-group row">
                            <label for="code_c_category2" class="col-md-3 col-form-label text-md-right">{{ __("Category2") }}</label>

                            <div class="col-md-7">
                                <?PHP                                  
                                    echo \vwmldbm\code\print_code('code_c_category2',$book->c_category2,'c_category2',null,null,null,null,null,"class='form-control'");
                                ?>
                                @error('c_category2')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>
                    @endif

                        <div class="form-group row">
                            <label for="c_lang" class="col-md-3 col-form-label text-md-right">{{ __("Language") }}</label>

                            <div class="col-md-7">
                                <?PHP                                  
                                    echo \vwmldbm\code\print_code('vwmldbm_c_lang',$book->c_lang,'c_lang',null,null,null,null,null,"class='form-control'");
                                ?>
                                @error('c_lang')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="hide_yn" class="col-md-3 col-form-label text-md-right">{{ __("Hide")}}</label>

                            <div class="col-md-7">
                                <span class='form-control border-0'>
                                  <?PHP                                  
                                    echo \vwmldbm\code\print_c_yn('hide_yn',$book->hide_yn,null,'RADIO',"");
                                  ?>
                                </span>
                                @error('hide_yn')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="hide_from_guest_yn" class="col-md-3 col-form-label text-md-right">{{ __("Hide from Guest") }}</label>

                            <div class="col-md-7">
                                <span class='form-control border-0'>
                                  <?PHP                                  
                                    echo \vwmldbm\code\print_c_yn('hide_from_guest_yn',$book->hide_from_guest_yn,null,'RADIO',"");
                                  ?>
                                </span>
                                @error('hide_from_guest_yn')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="e_resource_yn" class="col-md-3 col-form-label text-md-right">{{ __("e-Resource") }}</label>

                            <div class="col-md-7">
                                <span class='form-control border-0'>                            
                                  <?PHP
                                    echo \vwmldbm\code\print_c_yn('e_resource_yn',$book->e_resource_yn,null,'RADIO',null,'Y_BLUE');
                                  ?>
                                </span>
                                @error('e_resource_yn')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>
                        
                        <?PHP                           
                            $video_txt = edit_list_videos($book,$perm,$book->rid);
                        ?>
                        @if($video_txt!='')
                            <div class="form-group row">
                                <label for="video" class="col-md-3 col-form-label text-md-right">{{__('Video') }}</label>
                                <div class="col-md-7">
                                    <?=$video_txt?>                            
                                </div>
                            </div>
                        @endif

                        <div class="form-group row">
                            <label for="e-Resources" class="col-md-3 col-form-label text-md-right">
                                {{ __('e-Resources') }}
                                <?PHP 
                                    $post_max_size_mb=round($post_max_size/1000000,2);
                                ?>
                                <br><span style='color:magenta;'>({{__('Max File Size')}}: {{$post_max_size_mb}} MB) </span>
                            </label>

                            <div class="col-md-7">
                                <?PHP 
                                     echo edit_list_old_files($book,$perm,$book->rid); 
                             
                                ?>
                                @unless($isAdmin)
                                  <div class="small text-muted mb-2">
                                    {{ __('E-book storage used') }}:
                                    {{ number_format($usedBytes / 1048576, 2) }} MB /
                                    {{ number_format($quotaBytes / 1048576, 2) }} MB
                                  </div>
                                @endunless
                                <input name='openFile[]' id='filesToUpload' type='file' multiple='' class='dnd_file' onchange='check_ext(this);'>
                                <ol id='fileList'></ol>
                                
                                <div class='progress' id='progress_div' style='height:24px;'>
                                    <div class='bar' id='bar1'></div>
                                    <div class='percent' id='percent1'>0%</div>
                                </div>                                        
                                <script>
                                    var post_max_size=<?=$post_max_size?>;
                                    var upload_max_filesize=<?=$upload_max_filesize?>;
                                    var max_file_uploads=<?=($max_file_uploads-$num_already_files)?>;

                                    var input;
                                    var list;
                                    var file_ok;

                                    // Laravel upload endpoint: authorization and quota checked on server.
                                    function progress_upload(mode) {
                                        if (!validateBookJson()) return;
                                        const form = document.editForm;
                                        const input = document.getElementById('filesToUpload');
                                        if (!input || input.files.length === 0) {
                                            form.submit();
                                            return;
                                        }
                                        if (!file_ok) {
                                            alert('Please correct the file selection.');
                                            return;
                                        }
                                        const uploadUrl = "{{ route('book.ebooks.upload', ['book' => $book->id]) }}";
                                        const data = new FormData();
                                        Array.from(input.files).forEach(file => data.append('openFile[]', file));
                                        const bar = $('#bar1');
                                        const percent = $('#percent1');
                                        const xhr = new XMLHttpRequest();
                                        xhr.open('POST', uploadUrl, true);
                                        xhr.setRequestHeader('X-CSRF-TOKEN', @json(csrf_token()));
                                        xhr.setRequestHeader('Accept', 'application/json');
                                        document.getElementById('progress_div').style.display = 'block';
                                        xhr.upload.onprogress = function (event) {
                                            if (event.lengthComputable) {
                                                const val = Math.floor(event.loaded * 100 / event.total) + '%';
                                                bar.width(val);
                                                percent.text(val);
                                            }
                                        };
                                        xhr.onload = function () {
                                            let response = {};
                                            try { response = JSON.parse(xhr.responseText); } catch (e) {}
                                            if (xhr.status < 200 || xhr.status >= 300 || !response.success) {
                                                alert(response.message || (response.errors && Object.values(response.errors).flat().join('\n')) ||
                                                      ('Upload failed: HTTP ' + xhr.status));
                                                return;
                                            }
                                            bar.width('100%'); percent.text('100%');
                                            input.value = '';
                                            form.progress_up_flag.value = 'Y';
                                            form.operation.value = '';
                                            form.del_file.value = '';
                                            if (mode === 'HANDLE_COVER_IMG_TOO') {
                                                const coverInput = document.getElementById('cover_image');
                                                const cover = coverInput && coverInput.files[0];
                                                if (cover) {
                                                    const ext = cover.name.split('.').pop().toLowerCase();
                                                    const mime = ext === 'png' ? 'image/png' : 'image/jpeg';
                                                    document.getElementById('wise_photo_data').value = photoCanvas.toDataURL(mime);
                                                    coverInput.value = '';
                                                }
                                            }
                                            if (validateBookJson()) form.submit();
                                        };
                                        xhr.onerror = function () { alert('Network error uploading the e-books.'); };
                                        xhr.send(data);
                                    }

                                    function toggle_file_sub(obj){
                                        // Laravel upload endpoint is called by progress_upload(); do not change form.action. 
                                    }

                                    function check_ext(fobj) {
                                        if(fobj.files.length<1) return;
                                        for(var i=0; i<fobj.files.length; i++){
                                            var f_arr=fobj.files[i].name.split('.');
                                            var f_ext=f_arr[f_arr.length -1 ].toLowerCase();
                                            if(f_ext!='pdf' && f_ext!='mp4' && f_ext!='ogg'  && f_ext!='webm') {
                                                alert('{{__('PDF, mp4, ogg, webm only!')}}');
                                                fobj.value='';
                                                document.getElementById('fileList').innerHTML='';
                                                return;
                                            }
                                        }
                                        list_files();
                                        toggle_file_sub(fobj);
                                    }

                                    function list_files() {
                                        file_ok=true;
                                        input = document.getElementById('filesToUpload');
                                        list = document.getElementById('fileList');
                                        var total_size=0;
                                        //empty list for now...
                                        while (list.hasChildNodes()) {
                                            list.removeChild(list.firstChild);
                                        }
                                        //for every file...
                                        for (var x = 0; x < input.files.length; x++) {
                                            //add to list
                                            var li = document.createElement('li');
                                            li.textContent = input.files[x].name; // prevent filename HTML injection
                                            var fsize=input.files[x].size;                                        
                                                                               
                                            if(total_size>post_max_size) {
                                                file_ok=false;
                                            }
                                            if(input.files.length>max_file_uploads) {
                                                file_ok=false;
                                            }
                                                
                                            var fsizeVal;
                                            if(Math.ceil(fsize/1000)>1000) fsizeVal=Math.ceil(fsize/1000000) + " MB";
                                            else fsizeVal=Math.ceil(fsize/1000) + " KB";
                                            
                                            
                                            total_size+=fsize;
                                            if(fsize > upload_max_filesize) {
                                                li.innerHTML+= ":<font color=red> "+fsizeVal+"</font>";
                                                li.innerHTML+="<b> > <?=number_format($upload_max_filesize/1000000)."MB"?></b>";
                                                file_ok=false;			
                                                alert("{{__('File size is too big!')}} ("+Math.ceil(total_size/1000000)+" MB)");
                                            }
                                            else li.innerHTML+= ":<font color=blue> "+fsizeVal+"</font>";

                                            if(file_ok==false) {
                                                input.value=null;                                                
                                            }
                                            list.append(li);
                                        }
                                        
                                        if(total_size>post_max_size) {
                                            alert("{{__('Total file size is too big!')}} ("+Math.ceil(total_size/1000000)+" MB)");                                            
                                        }
                                        if(input.files.length>max_file_uploads) {
                                            alert("{{__('Number of files is too many!')}} ("+x+")");                                            
                                        }                                      
                                    }

                                    function del_file_func(val) {
                                        if (!validateBookJson()) return;
                                        const filename = String(val);
                                        let message = @json(__('Are you sure you want to delete this file?')) + "\n" + filename;
                                        // PDF deletion can archive histories tied to the reading source.
                                        if (/\.pdf$/i.test(filename.trim())) {
                                            message += "\n\n" + @json(__('Deleting this PDF may affect existing reading histories. Readers whose histories use this PDF will have their histories archived. They can still view saved progress and notes but cannot open PDF sections from those histories.'));
                                            message += "\n\n" + @json(__('If this is the main PDF then the current table of contents will also be cleared.'));
                                        }
                                        if (window.confirm(message)) {
                                            document.editForm.del_file.value=val;
                                            document.editForm.operation.value='DEL_FILE';
                                            document.editForm.submit();
                                        }
                                    }
                                </script>
                                @error('e_book')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <!-- Table of Contents (TOC) -->
                        <div class="form-group row">
                            <label for="toc" class="col-md-3 col-form-label text-md-right">
                                {{__("Table of Contents")}}
                            </label>
                            <div class="col-md-7">
                                <textarea id="toc"
                                    class="form-control @error('toc') is-invalid @enderror"
                                    name="toc"
                                    rows="10"
                                    autocomplete="off"
                                    autofocus>{{ old('toc', $book->toc ?? "") }}
                                </textarea>

                                @error('toc')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>
                        
                        <div class="form-group row">
                            <label for="auto_toc" class="col-md-3 col-form-label text-md-right">
                                {{__("ToC (Modifiable)")}}
                            </label>
                            <div class="col-md-7">
                                <textarea id="auto_toc"
                                    class="form-control @error('auto_toc') is-invalid @enderror"
                                    name="auto_toc"
                                    rows="4"
                                    autocomplete="off"
                                    autofocus>{{ $jsonFieldText(old('auto_toc', $book->getRawOriginal('auto_toc') ?? '')) }}</textarea>
                                <div id="auto_toc_json_error" class="invalid-feedback" role="alert"></div>
                                @error('auto_toc')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <!-- Meta Data from PDF -->
                        <div class="form-group row">
                            <label for="meta_data" class="col-md-3 col-form-label text-md-right">
                                {{__("Meta Data (PDF)")}}
                            </label>
                            <div class="col-md-7">
                                <textarea id="meta_data"
                                    class="form-control @error('meta_data') is-invalid @enderror"
                                    name="meta_data"
                                    rows="3"
                                    autocomplete="off"
                                    autofocus>{{ $jsonFieldText(old('meta_data', $book->meta_data ?? "")) }}</textarea>
                                <div id="meta_data_json_error" class="invalid-feedback" role="alert"></div>

                                @error('meta_data')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>
                        
                        <!-- Text from PDF -->
                        <div class="form-group row">
                            <label for="pdf_text" class="col-md-3 col-form-label text-md-right">
                                {{__("Text (PDF)")}}
                            </label>
                            <div class="col-md-7">
                                <textarea id="pdf_text"
                                    class="form-control @error('pdf_text') is-invalid @enderror"
                                    name="pdf_text"
                                    rows="4"
                                    autocomplete="off"
                                    autofocus>{{ $jsonFieldText(old('pdf_text', $bookTextMeta->text ?? "")) }}</textarea>
                                <div id="pdf_text_json_error" class="invalid-feedback" role="alert"></div>

                                @error('pdf_text')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>


                    @if(!empty($book->files))
                        <!-- Table of Contents (meta_data) -->
                        <div class="form-group row">
                            <label for="meta_data" class="col-md-3 col-form-label text-md-right">
                                <div style="margin-bottom: 10px;">{{ __("Auto Meta") }}</div>
                            </label>

                            <div class="col-md-7">
                                @php
                                // url for PDFviewer. Ensure the PDF URL is correctly formed
                                    $rfiles=explode(';',$book->rfiles);        
                                    $pdfUrl = session('app.url')."/lib/get_book_file.php?rf={$rfiles[0]}&rid={$book->rid}";
                                @endphp
                                <span class="mb-2">
                                    <button type="button" id="btn-auto_toc_js" class="btn btn-primary"
                                        data-pdf-url="{{ $pdfUrl }}">{{__("1. Meta Data from PDF")}} 
                                    </button>

                                    <script>
                                    (async function () {
                                        const btn = document.getElementById('btn-auto_toc_js');
                                        if (!btn) return;

                                        async function resolveDestToPageNum(pdf, dest) {
                                            let explicit = dest;
                                            if (typeof dest === 'string') {
                                                explicit = await pdf.getDestination(dest);
                                            }
                                            if (Array.isArray(explicit) && explicit[0]) {
                                                const pageIndex = await pdf.getPageIndex(explicit[0]);
                                                return pageIndex + 1;
                                            }
                                            return null;
                                        }

                                        async function flattenOutline(pdf, items, level = 1, acc = []) {
                                            for (const it of items) {
                                                const page = it.dest ? await resolveDestToPageNum(pdf, it.dest) : null;
                                                acc.push({
                                                    title: (it.title || '').trim(),
                                                    page,
                                                    start: page,
                                                    end: null,
                                                    level
                                                });
                                                if (it.items && it.items.length) {
                                                    await flattenOutline(pdf, it.items, level + 1, acc);
                                                }
                                            }
                                            return acc;
                                        }

                                        function finalizeRanges(flat, numPages) {
                                            for (let i = 0; i < flat.length; i++) {
                                                const cur = flat[i];
                                                if (cur.start == null) {
                                                    cur.end = null;
                                                    continue;
                                                }
                                                let nextStart = null;
                                                for (let j = i + 1; j < flat.length; j++) {
                                                    if (flat[j].level <= cur.level && flat[j].start != null) {
                                                        nextStart = flat[j].start;
                                                        break;
                                                    }
                                                }
                                                let end = (nextStart != null) ? (nextStart - 1) : numPages;
                                                if (end < cur.start) end = cur.start;
                                                if (cur.start < 1) cur.start = 1;
                                                if (end > numPages) end = numPages;
                                                cur.end = end;
                                            }
                                            return flat;
                                        }

                                        btn.addEventListener('click', async () => {
                                            const url = btn.dataset.pdfUrl;
                                            if (!url) return alert('Missing PDF URL');

                                            btn.disabled = true; const label = btn.innerHTML; btn.innerHTML = 'Reading…';
                                            try {
                                                const loadingTask = pdfjsLib.getDocument({
                                                    url,
                                                    disableAutoFetch: true,
                                                    disableStream: true
                                                });
                                                const pdf = await loadingTask.promise;

                                                // ----- (1) Get outline/ToC -----
                                                let outline = await pdf.getOutline();
                                                if (!outline) outline = [];
                                                const flat = await flattenOutline(pdf, outline);
                                                const withRanges = finalizeRanges(flat, pdf.numPages);

                                                // A PDF outline can exist without usable page destinations.
                                                // In that case, generate navigable reading sections as a fallback.
                                                const hasUsableOutline = withRanges.some(section =>
                                                    Number.isInteger(section.start) && section.start >= 1 &&
                                                    section.start <= pdf.numPages &&
                                                    Number.isInteger(section.end) && section.end >= section.start
                                                );

                                                if (hasUsableOutline) {
                                                    document.getElementById('toc').value = withRanges.map((x, i) => {
                                                        const indent = '  '.repeat(Math.max(0, x.level - 1));
                                                        let suffix = '';
                                                        if (x.start != null && x.end != null) {
                                                            suffix = (x.start === x.end) ? ` (p.${x.start})` : ` (pp.${x.start}–${x.end})`;
                                                        } else if (x.page != null) {
                                                            suffix = ` (p.${x.page})`;
                                                        }
                                                        return `${indent}${i + 1}. ${x.title}${suffix}`;
                                                    }).join('\n');
                                                    document.getElementById('auto_toc').value = JSON.stringify(withRanges);
                                                } else {
                                                    // No usable embedded ToC:
                                                    // 1–9 pages: a reading section for every page.
                                                    // 10+ pages: a reading section for every two pages.
                                                    const pagesPerSection = pdf.numPages < 10 ? 1 : 2;
                                                    const defaultToC = [];
                                                    for (let start = 1; start <= pdf.numPages; start += pagesPerSection) {
                                                        const end = Math.min(start + pagesPerSection - 1, pdf.numPages);
                                                        const title = start === end ? `Page ${start}` : `Pages ${start}–${end}`;
                                                        defaultToC.push({
                                                            idx: defaultToC.length,
                                                            title,
                                                            page: start,
                                                            start,
                                                            end,
                                                            level: 1
                                                        });
                                                    }
                                                    document.getElementById('auto_toc').value = JSON.stringify(defaultToC, null, 2);
                                                    document.getElementById('toc').value = defaultToC.map((section, i) => {
                                                        const suffix = section.start === section.end
                                                            ? `(p.${section.start})`
                                                            : `(pp.${section.start}–${section.end})`;
                                                        return `${i + 1}. ${section.title} ${suffix}`;
                                                    }).join('\n');
                                                    alert("{{ __('No ToC found!') }}" + '\n' +
                                                        `Generated ${defaultToC.length} reading sections.`);
                                                }

                                                // ----- (2) Get PDF metadata -----
                                                let { info, metadata } = await pdf.getMetadata();
                                                let metaData = {
                                                    Title: info.Title || "",
                                                    Author: info.Author || "",
                                                    Subject: info.Subject || "",
                                                    Keywords: info.Keywords || "",
                                                    Creator: info.Creator || "",
                                                    Producer: info.Producer || "",
                                                    CreationDate: info.CreationDate || "",
                                                    ModDate: info.ModDate || "",
                                                    MetadataXML: metadata ? metadata.getAll() : ""
                                                };
                                                document.getElementById('meta_data').value = JSON.stringify(metaData ?? {}, null, 2);

                                                // ----- (3) Get PDF text as JSON -----
                                                let textPages = [];
                                                for (let i = 1; i <= pdf.numPages; i++) {
                                                    let page = await pdf.getPage(i);
                                                    let content = await page.getTextContent();
                                                    let pageText = content.items.map(item => item.str).join(" ");
                                                    textPages.push({ page: i, text: pageText });
                                                }
                                                document.getElementById('pdf_text').value = JSON.stringify(textPages ?? [], null, 2);

                                            } catch (e) {
                                                console.error(e);
                                                alert('PDF processing failed: ' + e.message);
                                            } finally {
                                                btn.disabled = false; btn.innerHTML = label;
                                            }
                                        });
                                    })();
                                    </script>
                                </span>
                            <!-- End PDF Viewer URL -->                               
                               <span style="margin-left: 10px;">
                                  <!-- Meta Info by AI API -->
                                    <button
                                        type="button"
                                        id="btn-auto-meta"
                                        class="btn btn-info"
                                        data-url="{{ route('extract_meta', ['book' => $book->id]) }}">
                                        {{ __('2. Meta Info by AI') }}
                                    </button>

                                    <script>
                                        document.getElementById('btn-auto-meta').addEventListener('click', async function () {
                                            const btn = this;
                                            const url = btn.dataset.url; // e.g. /book/{id}/extract_meta

                                            const orig = btn.innerHTML;
                                            btn.disabled = true;
                                            btn.innerHTML = "{{__('Generating…')}}";

                                            try {
                                                // Send a bounded sample rather than uploading the entire book
                                                // again. The full PDF text remains in the form for Save.
                                                let pages;
                                                try {
                                                    pages = JSON.parse(document.getElementById('pdf_text').value);
                                                } catch (_) {
                                                    throw new Error('Invalid PDF text JSON. Extract the PDF text first.');
                                                }
                                                if (!Array.isArray(pages)) throw new Error('Extract the PDF text first.');
                                                const sample = [];
                                                let remaining = 24000;
                                                for (const page of pages) {
                                                    if (!page || typeof page.text !== 'string' || !page.text.trim()) continue;
                                                    const text = page.text.trim().slice(0, remaining);
                                                    sample.push({page: page.page, text});
                                                    remaining -= text.length;
                                                    if (sample.length >= 10 || remaining <= 0) break;
                                                }
                                                if (!sample.length) throw new Error('No readable PDF text found. Extract text or use OCR first.');
                                                const res = await fetch(url, {
                                                    method: 'POST',
                                                    credentials: 'same-origin',
                                                    headers: {
                                                        'Accept': 'application/json',
                                                        'Content-Type': 'application/json',
                                                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                                                    },
                                                    // Send the sample as JSON text for compatibility with legacy PHP controllers.
                                                    body: JSON.stringify({ pdf_text: JSON.stringify(sample) })
                                                });

                                                // Read the controller's diagnostic instead of discarding it.
                                                // Laravel may return HTML for a proxy/PHP error, so guard JSON parsing.
                                                let data = null;
                                                try { data = await res.json(); } catch (_) {}
                                                if (!res.ok) {
                                                    const detail = data && (data.error || data.message);
                                                    throw new Error(typeof detail === 'string' ? detail : 'HTTP ' + res.status + ' — check storage/logs/laravel.log');
                                                }
                                                if (!data) throw new Error('Invalid response from the metadata server.');

                                                if (data.meta_data) {
                                                    const metaField = document.getElementById('meta_info');
                                                    metaField.value = JSON.stringify(data.meta_data ?? {}, null, 2);
                                                    metaField.dispatchEvent(new Event('input', {bubbles:true}));
                                                } else {
                                                    alert("{{__('No Meta Info found!')}}");
                                                }
                                            } catch (e) {
                                                console.error('Book metadata generation:', e);
                                                alert('{{__("Failed to generate Auto Meta Info")}}: ' + e.message);
                                            } finally {
                                                btn.disabled = false;
                                                btn.innerHTML = orig;
                                            }
                                        });
                                        </script>

                                  <!-- end Meta Info by AI API -->  
                                </span>
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="meta_info" class="col-md-3 col-form-label text-md-right">
                                {{__("Meta Info (AI)")}}
                            </label>
                            <div class="col-md-7">
                                <textarea id="meta_info"
                                    class="form-control @error('meta_info') is-invalid @enderror"
                                    name="meta_info"
                                    rows="4"
                                    autocomplete="off"
                                    autofocus>{{ $jsonFieldText(old('meta_info', $metaInfoText)) }}</textarea>
                                <div id="meta_info_json_error" class="invalid-feedback" role="alert"></div>

                                @error('meta_info')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>
                    @endif
                        <div class="form-group row">
                            <label for="rdonly_pdf_yn" class="col-md-3 col-form-label text-md-right">{{ __("Readonly PDF") }}</label>

                            <div class="col-md-7">
                                <span class='form-control border-0'>
                                  <?PHP                                  
                                    echo \vwmldbm\code\print_c_yn('rdonly_pdf_yn',$book->rdonly_pdf_yn,null,'RADIO',"");
                                  ?>
                                </span>
                                @error('rdonly_pdf_yn')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>
                        
                        <div class="form-group row">
                            <label for="rdonly_video_yn" class="col-md-3 col-form-label text-md-right">{{ __("Readonly Video") }}</label>

                            <div class="col-md-7">
                                <span class='form-control border-0'>
                                  <?PHP                                  
                                    echo \vwmldbm\code\print_c_yn('rdonly_video_yn',$book->rdonly_video_yn,null,'RADIO',"");
                                  ?>
                                </span>
                                @error('rdonly_video_yn')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="e_res_af_login_yn" class="col-md-3 col-form-label text-md-right">{{ __("e-Resource after login") }}</label>

                            <div class="col-md-7">
                                <span class='form-control border-0'>
                                  <?PHP                                  
                                    echo \vwmldbm\code\print_c_yn('e_res_af_login_yn',$book->e_res_af_login_yn,null,'RADIO',"");
                                  ?>
                                </span>
                                @error('e_res_af_login_yn')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="desc" class="col-md-3 col-form-label text-md-right">{{ __("Description") }}</label>

                            <div class="col-md-7">
                                <textarea id="desc"  class="form-control @error('desc') is-invalid @enderror" name="desc" autocomplete="{{ old('desc') }}" autofocus>
                                    {{ $book->desc }}
                                </textarea>
                                @error('desc')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="url" class="col-md-3 col-form-label text-md-right">{{  __("URL") }}</label>

                            <div class="col-md-7">
                                <input id="url" type="text" class="form-control @error('url') is-invalid @enderror" name="url" value="{{ $book->url }}">

                                @error('url')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="publisher" class="col-md-3 col-form-label text-md-right">{{ __("Publisher") }}</label>

                            <div class="col-md-7">
                                <input id="publisher" type="text" class="form-control @error('publisher') is-invalid @enderror" name="publisher" value="{{ $book->publisher }}" autocomplete="{{ old('publisher') }}" autofocus>

                                @error('publisher')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>
                        
                        <div class="form-group row">
                            <label for="pub_date" class="col-md-3 col-form-label text-md-right">{{ __("Published Date") }}</label>

                            <div class="col-md-7">
                                <?PHP
                                    $pub_date="";
                                    if($book->pub_date) $pub_date=$book->pub_date->format('Y-m-d');
                                ?>
                                <input id="pub_date" type="text" autocomplete='off' class="form-control @error('pub_date') is-invalid @enderror" name="pub_date" value="{{ $pub_date }}"  autocomplete="{{ old('pub_date') }}" autofocus>
                                <script>
                                    $('#pub_date').datepicker({
                                        changeMonth: true,
                                        changeYear: true,
                                        yearRange:'1600:<?=date('Y')?>',
                                        showButtonPanel: true,                                        
                                        dateFormat:"yy-mm-dd",
                                    });
                                </script>
                                @error('pub_date')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>
                        
                        <div class="form-group row">
                            <label for="isbn" class="col-md-3 col-form-label text-md-right">{{ __("ISBN")  }}</label>

                            <div class="col-md-7">
                                <input id="isbn" type="text" class="form-control @error('isbn') is-invalid @enderror" name="isbn" value="{{ $book->isbn }}" autocomplete="{{ old('isbn') }}" autofocus>

                                @error('isbn')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="eisbn" class="col-md-3 col-form-label text-md-right">{{ __("eISBN") }}</label>

                            <div class="col-md-7">
                                <input id="eisbn" type="text" class="form-control @error('eisbn') is-invalid @enderror" name="eisbn" value="{{ $book->eisbn }}" autocomplete="{{ old('eisbn') }}" autofocus>

                                @error('eisbn')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="keywords" class="col-md-3 col-form-label text-md-right">{{ __("Keywords") }}</label>

                            <div class="col-md-7">
                                <input id="keywords" type="text" class="form-control @error('keywords') is-invalid @enderror" name="keywords" value="{{ $book->keywords }}" autocomplete="{{ old('Keywords') }}" autofocus>

                                @error('keywords')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="price" class="col-md-3 col-form-label text-md-right">{{ __("Price") }}</label>

                            <div class="col-md-7">
                                <input id="price" type="text" class="form-control @error('price') is-invalid @enderror" name="price" value="{{ $book->price }}" autocomplete="{{ old('price') }}" autofocus>

                                @error('price')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>


                        <div class="form-group row">
                            <label for="cover_image" class="col-md-3 col-form-label text-md-right">{{ __("Cover Image") }}</label>
                            <div class="col-md-7">
                                @if(!$book->cover_image)
                                    <input id="cover_image" type="file" class="form-file @error('cover_image') is-invalid @enderror" name="cover_image" value="{{ old('cover_image') }}" autofocus  onChange='check_file(this)'>
                                    @error('cover_image')
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $message }}</strong>
                                        </span>
                                    @enderror
                                @else 
                                    <img onClick='open_cover_img(this)' style='cursor:pointer;' src='{{config('app.url','/nwlibrary')}}/storage/cover_images/{{$_SESSION['lib_inst']}}/{{$book->cover_image}}' height='200'>
                                    &nbsp; <a href="javascript:confirm_del()"><img src="{{config('app.url','/nwlibrary')}}/image/button/trash.png" height='40' class='wlibrary_icon'></a>
                                    <input type='hidden' name='del_cover_image'>
                                    <script>
                                        function confirm_del(){
                                        if (!validateBookJson()) return;
                                            if(confirm("{{__('messages.delete')}}")){
                                                document.editForm.del_cover_image.value="DEL";
                                                document.editForm.submit();
                                            }
                                        }
                                   
                                        $(document).ready(function (){
                                            $( "#dialog" ).dialog({
                                                width:'auto',
                                                height:'auto',
                                                maxWidth:'400',
                                                autoOpen: false,
                                                position: {
                                                    my: 'middle',
                                                    at: 'top',
                                                    of: this,
                                                }
                                            });
                                        });

                                        function open_cover_img(obj){ 
                                            $('#dialog').dialog('open');    
                                            $('#dialog_img').attr("src",obj.src);                                            
                                        }
                                    </script>

                                    <div id="dialog" title="" style="display:none; align-top;">
                                        <img id='dialog_img' width='100%'>
                                    </div>    
                                @endif
                            </div>
                        </div>

                        <div class="form-group row mb-0">
                            <div class="col-md-7 offset-md-4">
                                <button type="button" onClick="check_img_submit()" class="btn btn-primary">
                                    {{ __('Submit') }}
                                </button>
                                &nbsp; 
                                <button type="button" class="btn btn-success" onClick="window.location='{{config('app.url','/mindbridger')}}/book'">
                                    {{ __('List') }}
                                </button>
                            </div>
                            <input type='hidden' name="operation">
                            <input name='file_name' type='hidden'/>
                            <input name='wise_photo_data' id='wise_photo_data' type='hidden'/>
                        </div>

                        @if(!$book->cover_image)
                          <div class="d-flex">
                            <div class="mx-auto container text-center">                                
                                <center>
                                <canvas id='photoCanvas' width='300' height='200' style='display:block;'></canvas>
                                <script>
                                    var photoCanvas=document.getElementById('photoCanvas');
                                    var phtoImg = new Image();
                                    
                                    function check_img_submit() {
                                        if (!validateBookJson()) return;
                                        if(document.editForm['openFile[]'].value!='') { // Check if e-resource file was selected
                                            progress_upload('HANDLE_COVER_IMG_TOO'); 
                                            return; 
                                        }
                                        var f_name = document.getElementById('cover_image').files[0];
                                        if(typeof f_name !='undefined') {
                                            f_name_arr=f_name.name.split('.');
                                            var f_ext = f_name_arr[f_name_arr.length - 1].toLowerCase();
                                            
                                            var dataURL;
                                            if(f_ext=='jpg' || f_ext=='jpeg') dataURL=photoCanvas.toDataURL("image/jpeg");
                                            else if(f_ext=='png') dataURL=photoCanvas.toDataURL("image/png");
                                            
                                            document.getElementById('wise_photo_data').value = dataURL;
                                            document.editForm.cover_image.value=''; // empty file because we are not uploading file but string (wise_photo_data)
                                            document.editForm.operation.value='FUPLOAD'; 
                                        }
                                       document.editForm.submit();
                                    }

                                    function check_file(fobj) {
                                        if(fobj.files[0].name=='') document.editForm.file_name.value='';
                                        else document.editForm.file_name.value=fobj.files[0].name;
                                        
                                        var f_name_arr = fobj.files[0].name.split('.');
                                        var f_ext = f_name_arr[f_name_arr.length - 1].toLowerCase();
                                        if(f_ext!='jpg' && f_ext!='jpeg' && f_ext!='png') {
                                            alert('JPG/PNG File only!');
                                            fobj.value='';
                                        }
                                        else pic_load_resize(phtoImg,photoCanvas,<?=$IMG_WIDTH?>);
                                    }                               

                                    function pic_load_resize(img,canvas,width) {                                    
                                        var ctx = canvas.getContext("2d");
                                        var fileObj=document.getElementById('cover_image').files[0];
                                        img.src=URL.createObjectURL(fileObj);
                                        img.onload = function(){
                                            var factor=1;
                                            var iw=img.width;
                                            var ih=img.height;
                                            if(iw>width) factor=width/iw;
                                            canvas.width=iw*factor;
                                            canvas.height=ih*factor;                                        
                                                
                                            ctx.drawImage(img, 0,0, canvas.width, canvas.height);
                                            document.getElementById('rot_bttn').style.display='';
                                        }
                                        
                                    }

                                    function rotate(canvas,deg){
                                        // deg has no effect here
                                        
                                        // 1. Change Canvas Size
                                        // 2. ctx rotation
                                        // 3. drawImage
                                        
                                        // http://jsfiddle.net/remkohdev/7fw66/
                                        
                                        var ctx = canvas.getContext("2d");
                                        
                                        if(typeof rotate.cnt =='undefined') rotate.cnt=0;
                                        rotate.cnt++;

                                        h=canvas.height;
                                        w=canvas.width;

                                        canvas.width=h;
                                        canvas.height=w;

                                        if(rotate.cnt%4==1){
                                            ctx.translate(h,0);
                                            ctx.rotate(90 * Math.PI / 180); 
                                        }
                                        else if(rotate.cnt%4==2){
                                            ctx.translate(h/2,w/2);
                                            ctx.rotate(180 * Math.PI / 180); 
                                            ctx.translate(-h/2,-w/2);
                                        }
                                        else if(rotate.cnt%4==3){
                                            ctx.translate(w-h,w);
                                            ctx.rotate(270 * Math.PI / 180); 
                                            ctx.translate(0,-(w-h));
                                        }
                                        
                                        if(rotate.cnt%2==1){
                                            ctx.drawImage(phtoImg,0,0,w,h);
                                        }
                                        else ctx.drawImage(phtoImg,0,0,h,w);
                                    }
                                 </script>
                                </center>        
                            </div>                                                   
                          </div>                        
                          <div class='container text-center'>
                            <button id='rot_bttn' class='btn btn-outline-primary' type='button' onClick="rotate(document.getElementById('photoCanvas'),90)" style='display:none;'>
                                {{__('Rotate')}}
                            </button>
                          </div>
                        @else 
                            <script>
                                function check_img_submit(){
                                        if (!validateBookJson()) return;                                   
                                    if(document.editForm['openFile[]'].value!='') progress_upload(null);
                                    else document.editForm.submit();
                                }
                            </script>
                        @endif                       
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="container col-md-8"> 
    <table class="table table-striped">
      <tr>
        <th> </th>
                                        <th>{{__("barcode")}}</th>
                                <th>{{__("call_no")}}</th>
                                <th>{{__("location")}}</th>
                                <th>{{__("c_rstatus")}}</th>
        <th>
            @if($isAdmin)
            <button type='button' class='btn btn-outline-info' onClick="window.location='{{config('app.url','/mindbridger')}}/book_copy/create/{{$book->id}}'">
                    + 
            </button>
            @endif           
        </th>
      </tr>
      <?PHP $cnt=1; ?>
      @foreach($book_copy as $bc)                  
        <tr>
            <td>{{$cnt++}}</td> 
            <td>{{$bc['barcode']}}</td>
            <td>{{$bc['call_no']}}</td>
            <td>{{$bc['location']}}</td>
            <td>
                <?PHP
                    if(isset($c_rstatus_arr[$bc['c_rstatus']])) echo $c_rstatus_arr[$bc['c_rstatus']];
                ?>
            </td>
            <td>
                @if($isAdmin)
                <a href="{{config('app.url','/mindbridger')}}/book_copy/{{$bc['id']}}/edit">
                    <img src="{{config('app.url','/mindbridger')}}/image/button/mod_bw.png" class="zoom">
                </a>
                @endif
            </td>
        </tr>
      @endforeach
    </table>
</div>
<br><br>
@endsection