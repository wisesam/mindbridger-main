<?php
    // Pre-loading the code values for performance
    $field_arr=array();
    \vwmldbm\code\get_field_name_all('book',$field_arr);
    $IMG_WIDTH =600; // cover photo image resolution
    
    $book=Session::get('book');
    if(!isset($book)){ // fresh creation. If it is set, comes back due to duplicate ISBN/e-ISBN 
        $book=array();
        foreach($field_arr as $key => $val) $book[$key]=null;
    }
?>

@extends('layouts.root')
@section('content')
<script src="{{ auto_asset('/lib/jquery/jquery.form.min.js') }}"></script>
<script src="{{ auto_asset('/lib/ckeditor_4c/ckeditor.js') }}"></script>
<script>
    $(document).ready(function() {
        CKEDITOR.replace( 'desc',{
            customConfig: '{{config('app.url')}}/lib/ckeditor_4c/config_gen.js'
        });
    });
</script>

<div class="container mb-create-book">
    <div class="row justify-content-center">
        <div class="col-xl-10 col-12">
            <div class="card mb-create-card">
                <h1 class="card-header mb-create-title">{{ __('Register Book') }}</h1>

                <div class="card-body">
                    @unless(Auth::user()->isAdmin())
                    @php
                        $mbUsed = \App\Services\BookStorageQuota::usedBytes(Auth::user());
                        $mbLimit = Auth::user()->bookDiskQuotaBytes();
                        $mbUsedPercent = $mbLimit > 0 ? min(100, max(0, round($mbUsed * 100 / $mbLimit))) : 0;
                    @endphp
                    <div class="mb-create-quota">
                        <div class="d-flex flex-wrap justify-content-between">
                            <strong>{{ __('E-book storage used') }}</strong>
                            <span>{{ number_format($mbUsed / 1048576, 2) }} MB / {{ number_format($mbLimit / 1048576, 2) }} MB</span>
                        </div>
                        <div class="mb-create-quota-track" role="progressbar" aria-label="{{ __('E-book storage used') }}" aria-valuenow="{{ $mbUsedPercent }}" aria-valuemin="0" aria-valuemax="100">
                            <div style="width:{{ $mbUsedPercent }}%;"></div>
                        </div>
                    </div>
                    @endunless
                    <form method="POST" name='createForm' action="{{auto_url(route('book.store', [], false))}}" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="hide_from_guest_yn" value="Y">
                        <input type="hidden" name="rdonly_pdf_yn" value="Y">
                        <input type="hidden" name="rdonly_video_yn" value="Y">
                        <input type="hidden" name="e_res_af_login_yn" value="N">

                      

                        <section class="mb-create-section">
                            <h2>{{ __('Book details') }}</h2>
                            <div class="mb-create-grid">
                        <div class="form-group mb-create-field mb-create-wide">
                            <label for="title" class="col-form-label">{{ __('Title') }}</label>

                            <div class="mb-create-control">
                                <input id="title" type="text" class="form-control @error('title') is-invalid @enderror" name="title" value="{{ old('title', $book['title']) }}" required autofocus>

                                @error('title')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group mb-create-field">
                            <label for="author" class="col-form-label">{{ __('Author') }}</label>

                            <div class="mb-create-control">
                                <input id="author" type="text" class="form-control @error('author') is-invalid @enderror" name="author" value="{{ old('author', $book['author']) }}">

                                @error('author')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group mb-create-field">
                            <label for="creator" class="col-form-label">{{ __('Creator') }}</label>
                            <div class="mb-create-control">
                                <input id="creator" type="text" class="form-control" value="{{ Auth::user()->name }}" readonly>
                                <small class="form-text text-muted">{{ __('Uploaded by your account') }}</small>
                            </div>
                        </div>

                        <div class="form-group mb-create-field mb-create-wide">
                            <label for="desc" class="col-form-label">{{ __('Description') }}</label>

                            <div class="mb-create-control">
                                <textarea id="desc" type="text" class="form-control @error('desc') is-invalid @enderror" name="desc">
                                    {{$book['desc']}}
                                </textarea>
                                @error('desc')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>
                            </div>
                        </section>

                        <section class="mb-create-section">
                            <h2>{{ __('Classification') }}</h2>
                            <div class="mb-create-grid">

                        <div class="form-group mb-create-field">
                            <label for="c_rtype" class="col-form-label">{{ __('Resource Type') }}</label>

                            <div class="mb-create-control">
                                <?PHP
                                     echo \vwmldbm\code\print_code('code_c_rtype',$book['c_rtype'],'c_rtype',null,null,null,null,null,"class='form-control'");
                                ?>
                                @error('c_rtype')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>
                    
                    @if(\vwmldbm\code\is_code_usable('code_c_genre'))
                        <div class="form-group mb-create-field">
                            <label for="c_genre" class="col-form-label">{{ __('Genre') }}</label>

                            <div class="mb-create-control">
                                <?PHP                                  
                                    echo \vwmldbm\code\print_code('code_c_genre',$book['c_genre'],'c_genre',null,null,null,null,null,"class='form-control'");
                                ?>
                                @error('c_genre')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>
                    @endif

                    @if(\vwmldbm\code\is_code_usable('code_c_grade'))    
                        <div class="form-group mb-create-field">
                            <label for="c_grade" class="col-form-label">{{ __('Grade') }}</label>

                            <div class="mb-create-control">
                                <?PHP                                  
                                    echo \vwmldbm\code\print_code('code_c_grade',$book['c_grade'],'c_grade',null,null,null,null,null,"class='form-control'");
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
                        <div class="form-group mb-create-field">
                            <label for="c_category" class="col-form-label">{{ __('Category') }}</label>

                            <div class="mb-create-control">
                                <?PHP                                  
                                    echo \vwmldbm\code\print_code('code_c_category',$book['c_category'],'c_category',null,null,null,null,null,"class='form-control'");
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
                        <div class="form-group mb-create-field">
                            <label for="c_category2" class="col-form-label">{{ __('Category2') }}</label>

                            <div class="mb-create-control">
                                <?PHP                                  
                                    echo \vwmldbm\code\print_code('code_c_category2',$book['c_category2'],'c_category2',null,null,null,null,null,"class='form-control'");
                                ?>
                                @error('c_category2')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>
                    @endif
                    
                        <div class="form-group mb-create-field">
                            <label for="c_lang" class="col-form-label">{{ __('Language') }}</label>

                            <div class="mb-create-control">
                                <?PHP                                  
                                    echo \vwmldbm\code\print_code('vwmldbm_c_lang',old('c_lang', $book['c_lang'] ?? null),'c_lang',null,null,null,null,null,"class='form-control'");
                                ?>
                                @error('c_lang')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>
                            </div>
                        </section>

                        <section class="mb-create-section">
                            <h2>{{ __('Access settings') }}</h2>
                            <div class="mb-create-grid">

                        <div class="form-group mb-create-field">
                            <span class="col-form-label d-block">{{ __('Hide') }}</span>

                            <div class="mb-create-control">
                                <div class="mb-create-options" role="group" aria-label="{{ __('Hide') }}">
                                    @foreach(['Y' => __('Yes'), 'N' => __('No')] as $optionValue => $optionLabel)
                                        <label class="mb-create-option">
                                            <input type="radio" name="hide_yn" value="{{ $optionValue }}" {{ old('hide_yn', $book['hide_yn'] ?: 'N') === $optionValue ? 'checked' : '' }}>
                                            <span>{{ $optionLabel }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('hide_yn')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group mb-create-field">
                            <span class="col-form-label d-block">{{ __('e-Resource') }}</span>

                            <div class="mb-create-control">
                                <div class="mb-create-options" role="group" aria-label="{{ __('e-Resource') }}">
                                    @foreach(['Y' => __('Yes'), 'N' => __('No')] as $optionValue => $optionLabel)
                                        <label class="mb-create-option">
                                            <input type="radio" name="e_resource_yn" value="{{ $optionValue }}" {{ old('e_resource_yn', $book['e_resource_yn'] ?: 'Y') === $optionValue ? 'checked' : '' }} onchange="e_resource_alert(this)">
                                            <span>{{ $optionLabel }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('e_resource_yn')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                                <script>
                                    function e_resource_alert(obj){
                                        if(obj.value=='Y') {
                                            alert(@json(__('Save the book before uploading e-Resources.')));
                                        }
                                    }
                                </script>
                            </div>
                        </div>
                            </div>
                        </section>

                        <section class="mb-create-section">
                            <h2>{{ __('Publication details') }}</h2>
                            <div class="mb-create-grid">

                        <div class="form-group mb-create-field">
                            <label for="publisher" class="col-form-label">{{ __('Publisher') }}</label>

                            <div class="mb-create-control">
                                <input id="publisher" type="text" class="form-control @error('publisher') is-invalid @enderror" name="publisher" value="{{ $book['publisher'] }}">

                                @error('publisher')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>
                        
                        <div class="form-group mb-create-field mb-create-wide">
                            <label for="url" class="col-form-label">{{ __('URL') }}</label>

                            <div class="mb-create-control">
                                <input id="url" type="text" class="form-control @error('url') is-invalid @enderror" name="url" value="{{ $book['url'] }}">

                                @error('url')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group mb-create-field">
                            <label for="pub_date" class="col-form-label">{{ __('Published Date') }}</label>

                            <div class="mb-create-control">
                                <input id="pub_date" type="text" class="form-control @error('pub_date') is-invalid @enderror" name="pub_date" value="{{ $book['pub_date'] }}">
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
                        
                        <div class="form-group mb-create-field">
                            <label for="isbn" class="col-form-label">{{ __('ISBN') }}</label>

                            <div class="mb-create-control">
                                <input id="isbn" type="text" class="form-control @error('isbn') is-invalid @enderror" name="isbn" value="{{ $book['isbn'] }}">

                                @error('isbn')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group mb-create-field">
                            <label for="eisbn" class="col-form-label">{{ __('eISBN') }}</label>

                            <div class="mb-create-control">
                                <input id="eisbn" type="text" class="form-control @error('eisbn') is-invalid @enderror" name="eisbn" value="{{ $book['eisbn'] }}">

                                @error('eisbn')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group mb-create-field mb-create-wide">
                            <label for="keywords" class="col-form-label">{{ __('Keywords') }}</label>

                            <div class="mb-create-control">
                                <input id="keywords" type="text" class="form-control @error('keywords') is-invalid @enderror" name="keywords" value="{{ $book['keywords'] }}">

                                @error('keywords')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group mb-create-field">
                            <label for="price" class="col-form-label">{{ __('Price') }}</label>

                            <div class="mb-create-control">
                                <input id="price" type="text" class="form-control @error('price') is-invalid @enderror" name="price" value="{{ $book['price'] }}">

                                @error('price')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>
                            </div>
                        </section>

                        <section class="mb-create-section">
                            <div class="mb-create-grid">

                        <div class="form-group mb-create-field mb-create-wide">
                            <label for="cover_image" class="col-form-label">{{ __('Cover Image') }}</label>
                            <div class="mb-create-control">
                                <input id="cover_image" type="file" class="form-file @error('cover_image') is-invalid @enderror" name="cover_image" accept="image/jpeg,image/png" onChange='check_file(this)'>
                                @error('cover_image')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>
                            </div>
                        <div class="d-flex">
                            <div class="mx-auto container text-center">                                
                                <center>
                                <canvas id='photoCanvas' width=300 height=200 style='display:none; max-width:100%; height:auto; margin: 1rem auto;'></canvas>
                                <script>
                                    var photoCanvas=document.getElementById('photoCanvas');
                                    var phtoImg = new Image();
                                    
                                    function check_img_submit() {
                                        if (!document.createForm.reportValidity()) return;
                                        var f_name = document.getElementById('cover_image').files[0];
                                        if(f_name) {
                                            if (photoCanvas.style.display === 'none') return; // wait for image decode
                                            f_name_arr=f_name.name.split('.');
                                            var f_ext = f_name_arr[f_name_arr.length - 1].toLowerCase();
                                            
                                            var dataURL;
                                            if(f_ext=='jpg' || f_ext=='jpeg') dataURL=photoCanvas.toDataURL("image/jpeg");
                                            else if(f_ext=='png') dataURL=photoCanvas.toDataURL("image/png");
                                            
                                            document.getElementById('wise_photo_data').value = dataURL;
                                            document.createForm.cover_image.value=''; // empty file because we are not uploading file but string (wise_photo_data)
                                            document.createForm.operation.value='FUPLOAD'; 
                                        }
                                        
                                        document.createForm.submit();
                                    }

                                    function check_file(fobj) {
                                        photoCanvas.style.display='none';
                                        document.getElementById('rot_bttn').style.display='none';                                       
                                        if (!fobj.files.length) { document.createForm.file_name.value=''; photoCanvas.style.display='none'; document.getElementById('rot_bttn').style.display='none'; return; }
                                        if(fobj.files[0].name=='') document.createForm.file_name.value='';
                                        else document.createForm.file_name.value=fobj.files[0].name;

                                        var f_name_arr = fobj.files[0].name.split('.');
                                        var f_ext = f_name_arr[f_name_arr.length - 1].toLowerCase();
                                        if(f_ext!='jpg' && f_ext!='jpeg' && f_ext!='png') {
                                            alert(@json(__('JPG or PNG only!')));
                                            fobj.value='';
                                        }
                                        else pic_load_resize(phtoImg,photoCanvas,<?=$IMG_WIDTH?>);
                                    }                               

                                    function pic_load_resize(img,canvas,width) { 
                                                         
                                        var ctx = canvas.getContext("2d");
                                        var fileObj=document.getElementById('cover_image').files[0];
                                        var objectUrl=URL.createObjectURL(fileObj);
                                        img.onload = function(){
                                            URL.revokeObjectURL(objectUrl);
                                            var factor=1;
                                            var iw=img.width;
                                            var ih=img.height;
                                            if(iw>width) factor=width/iw;
                                            canvas.width=iw*factor;
                                            canvas.height=ih*factor;                                        
                                                
                                            ctx.drawImage(img, 0,0, canvas.width, canvas.height);
                                            canvas.style.display='block';
                                            document.getElementById('rot_bttn').style.display='';
                                            rotate.cnt=0;
                                        };
                                        img.onerror = function(){
                                            URL.revokeObjectURL(objectUrl);
                                            document.createForm.cover_image.value='';
                                            document.createForm.file_name.value='';
                                            alert(@json(__('JPG or PNG only!')));
                                        };
                                        img.src=objectUrl;
                                        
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
                        </section>
                        <div class="mb-create-actions">
                            <div class="d-flex flex-wrap mb-create-action-group">
                                <button type="button" onClick="check_img_submit()"  class="btn btn-primary">
                                    {{ __('Register') }}
                                </button>
                                
                                <button type="button" class="btn btn-outline-secondary" onClick="window.location='{{config('app.url','/wlibrary')}}/book'">
                                    {{ __('List') }}
                                </button>
                            </div>
                            <input type=hidden name="operation">
                            <input type='hidden' name='file_name'>
                            <input name='wise_photo_data' id='wise_photo_data' type='hidden'/>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.mb-create-book { padding-top: 1.5rem; padding-bottom: 2rem; color: #243649; }
.mb-create-book .mb-create-card { background: #f5f8fb; border: 1px solid #dce5ed; border-radius: 13px; box-shadow: 0 6px 22px rgba(35,58,80,.07); overflow: hidden; }
.mb-create-book .mb-create-title { font-size: 1.35rem; font-weight: 650; color: #29455e; margin:0; padding: 1.15rem 1.5rem; background: #fff; border-bottom: 1px solid #dce5ed; }
.mb-create-book .card-body { padding: 1.25rem; }
.mb-create-quota { color:#31566c; background:#e9f3f6; border:1px solid #d2e5eb; padding:.9rem 1rem; border-radius:9px; margin-bottom:1rem; font-size:.88rem; }
.mb-create-quota-track { height:7px; background:#cddfe6; overflow:hidden; border-radius:4px; margin-top:.7rem; }
.mb-create-quota-track > div { height:100%; background:#458b9e; border-radius:4px; }
.mb-create-section { background:#fff; border:1px solid #dce5ed; border-radius:10px; padding:1.15rem; margin:0 0 1rem; }
.mb-create-section h2 { font-size:1.06rem; font-weight:650; color:#29455e; margin:0 0 .9rem; padding-bottom:.7rem; border-bottom:1px solid #e6edf3; }
.mb-create-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); column-gap:1.1rem; row-gap:.85rem; }
.mb-create-field { min-width:0; margin:0; }
.mb-create-wide { grid-column:1/-1; }
.mb-create-field .col-form-label { padding:0 0 .35rem; font-weight:600; font-size:.91rem; }
.mb-create-control { min-width:0; }
.mb-create-control .form-control { border:1px solid #cdd9e3; border-radius:7px; min-height:42px; background-color:#fff; }
.mb-create-control .form-control[readonly] { background:#edf2f6; color:#647381; }
.mb-create-control .form-control:focus { border-color:#6b9aaf; box-shadow:0 0 0 3px rgba(69,139,158,.15); }
.mb-create-options { display:flex; gap:.6rem; flex-wrap:wrap; }
.mb-create-option { border:1px solid #dce5ed; background:#f7f9fb; border-radius:7px; display:flex; align-items:center; gap:.4rem; padding:.55rem .85rem; margin:0; cursor:pointer; }
.mb-create-actions { padding:.25rem 0 0; }
.mb-create-action-group { gap:.6rem; justify-content:flex-end; }
.mb-create-action-group .btn { min-width:110px; border-radius:7px; padding:.55rem 1.1rem; }
@media(max-width:767px) {
  .mb-create-book { padding-top:.75rem; }
  .mb-create-book .card-body { padding:.75rem; }
  .mb-create-section { padding:.85rem; }
  .mb-create-grid { grid-template-columns:minmax(0,1fr); }
}
</style>
<script>
$(function () {
    $('.mb-create-book select').each(function () {
        var option = this.options[0];
        if (option && /^\s*--\s*Select\s*--\s*$/i.test(option.text)) {
            option.text = @json(__('Select'));
        }
    });
});
</script>

@endsection
