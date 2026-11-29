<?php
namespace App\Models;

use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Lang;
use App\Libraries\Code; // [SJH]

class User extends Authenticatable
{
    use Notifiable, HasFactory, Notifiable;
    
    // // Primary key
    // public $primaryKey=['inst','id'];
    public $primaryKey='email';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'inst', 'id', 'name', 'email', 'password','code_c_utype','utype','ustatus',
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public $incrementing = false; // SJH to treat ID as string not int
    
    // protected function setKeysForSaveQuery(Builder $query) // [SJH] Should be added because of composite primary key
    // {
    //     return $query->where('inst', session('lib_inst'))
    //                  ->where('id', $this->getAttribute('id'));
    // }

    /** 
     * [SJH] Count the number of users
     *
     * @var integer
     */
    static protected function num($opt=null){      
        if($opt=='EXCEPT_ADMIN') 
            $cnt=User::where('inst',session('lib_inst'))->where('utype','<>','SA')->where('utype','<>','A')->count();
        else $cnt=User::where('inst',session('lib_inst'))->count();

        return $cnt;
    }

    /** 
     * [SJH] Count the number of Super Admin
     *
     * @var integer
     */
    static protected function count_super_admin(){
        try {
            $lib_inst=session('lib_inst')?? config('app.inst'); // [SJH] default inst is 1
            $res = DB::select("select count(id) as cnt from ".config('database.connections.mysql.prefix')."users where inst='$lib_inst' and utype='SA'");
         
        // $res = User::select('id')
        //     ->where('utype','10')->take(1)->get();

            return $res[0]->cnt;

        } catch (\Exception $e) {
           if($e->getCode() == '42S02') die("Please Contact the webmaster"); // [SJH] default inst is 1
        }
    }

     /** 
     * [SJH] return whether the user is admin or not
     *
     * @var bool
     */
    public function isAdmin($which=null,$uid=null) { // [SJH]

        if($uid) { // user is given
            $u=new User(['inst'=>session('lib_inst'),'id'=>$uid]);
            if(!$which && ($u->utype=='SA'||$u->utype=='A')) return true;
            else if($which=='SA' && $u->utype=='SA') return true;
            else if($which=='A' && $u->utype=='A') return true;
            else return false;
        }
        else {  // user is not given
            if(!$which && ($this->utype=='SA'||$this->utype=='A')) return true;
            else if($which=='SA' && $this->utype=='SA') return true;
            else if($which=='A' && $this->utype=='A') return true;
            else return false;
        }
    }

    public static function checkAdmin($which,$uid) { // [SJH]
        if($uid) { // user is given
            $arr=Array('inst','id');
            $u=new User($arr);
            if(!$which && ($u->utype=='SA'||$u->utype=='A')) return true;
            else if($which=='SA' && $u->utype=='SA') return true;
            else if($which=='A' && $u->utype=='A') return true;
            else return false;
        }
    }

    // protected $appends = [ 'custom' ];  // added by [SJH]. Is it working? 
    
    public static function print_utype($field_name=null, $t=null,$fevent=null,$opt=null) {
        if(!$field_name) $field_name="utype";
        $super_admin_selected=null;
        $admin_selected=null;
        $guest_selected=null;
        $member_selected=null;
        $default_selected=null;

        if($t=='SA') $super_admin_selected=" selected";
        else if($t=='A') $admin_selected=" selected";
        else if($t=='M') $member_selected=" selected";
        else if($t=='G') $guest_selected=" selected";
        else $default_selected=" selected";

        if($opt=='SHORT') {
            $rval="<select name='$field_name' class='form-control w-auto d-inline ' $fevent>
                <option value='' $default_selected>-- ".Lang::get('messages.select')." --</option>";
        }
        else {
            $rval="<select name='$field_name' class='browser-default custom-select' $fevent>
                <option value='' $default_selected>-- ".Lang::get('messages.select')." --</option>";
        }
        
        
        if(Auth::user()->isAdmin('SA')) $rval.=" <option value='SA' $super_admin_selected>".__('messages.sup_admin')."</option>";
       
        $rval.="<option value='A' $admin_selected>".__('messages.admin')."</option>
            <option value='M' $member_selected>".__('messages.member')."</option>
            <option value='G' $guest_selected>".__('messages.guest')."</option> 
        </select>";

        return $rval;
    }

    public static function get_utype($t) {
        if($t=='SA') return(__('messages.sup_admin'));
        else if($t=='A') return(__('messages.admin'));
        else if($t=='M') return(__('messages.member'));
        else if($t=='G') return(__('messages.guest'));
    }

    public function get_wv2utype() {
        $inst=session('lib_inst'); 
        $res = DB::select("select w2_utype from ".config('database.connections.mysql.prefix')."code_c_utype where inst='$inst' and c_lang='10' and code='{$this->code_c_utype}'");
        if(isset($res[0]->w2_utype))
			return $res[0]->w2_utype;
    }

    public static function get_w2utype_code($c) {
        $inst=session('lib_inst'); 
        $res = DB::select("select code from ".config('database.connections.mysql.prefix')."code_c_utype where inst='$inst' and c_lang='10' and w2_utype='$c' order by default_utype_yn desc");
        if(isset($res[0]->code))
			return $res[0]->code;
    }

    public static function is_wv2_lib_Admin($c) {
        if(session('lib_inst')==1) { // super institution, so read from config
            $sa=config('app.wv2_lib_super_admin');
            $a=config('app.wv2_lib_admin');
        }
        else {
            $theInst=new \vwmldbm\code\Inst_var(session('lib_inst'));
            $sa=explode(',',$theInst->other_prg_sadm);
            $a=explode(',',$theInst->other_prg_adm);
        }

        if(array_search($c,$sa)!==false) return "SA";
        else if(array_search($c,$a)!==false) return "A";
        else false;
    }

    public static function print_ustatus($field_name=null, $t=null,$fevent=null) {
        if(!$field_name) $field_name="ustatus";
        $active_selected=null;
        $inactive_selected=null;
        $suspended_selected=null;
        $pwd_suspended_selected=null;
        $terminated_selected=null;
        $default_selected=null;
        
        if($t=='A') $active_selected=" selected";
        else if($t=='I') $inactive_selected=" selected";
        else if($t=='S') $suspended_selected=" selected";
        else if($t=='PS') $pwd_suspended_selected=" selected";
        else if($t=='T') $terminated_selected=" selected";
        else $default_selected=" selected";

        $rval="<select name='$field_name' class='browser-default custom-select' $fevent>
                <option value='' $default_selected>-- ".Lang::get('messages.select')." --</option>";
        
        $rval.="<option value='A' $active_selected>".__('messages.active')."</option>
            <option value='I' $inactive_selected>".__('messages.inactive')."</option>
            <option value='S' $suspended_selected>".__('messages.suspended')."</option> 
            <option value='PS' $pwd_suspended_selected>".__('messages.pwd_suspended')."</option> 
            <option value='T' $terminated_selected>".__('messages.terminated')."</option> 
        </select>";

        return $rval;
    }

    public static function get_ustatus($t) {
        if($t=='A') return(__('messages.active'));
        else if($t=='I') return(__('messages.inactive'));
        else if($t=='S') return(__('messages.suspended'));
        else if($t=='PS') return(__('messages.pwd_suspended'));
        else if($t=='T') return(__('messages.terminated'));
    }

    public static function is_dup_email($email) {
        $inst=session('lib_inst'); 
        $res = DB::select("select id from ".config('database.connections.mysql.prefix')."users where email='$email'");
        if(isset($res[0]->id)) return $res[0]->id;
		else return null;
    }

    /**
     * Users.utype maps to code_c_utype.w2_utype (SA/A/M/G legacy role).
     * Ordinary users may publish only if create_yn = Y for that role
     * in their institution. c_lang = 10 is the canonical EN row used
     * by the existing get_w2utype_code() lookup.
     *
     * The default_utype_yn flag selects a default code; it does NOT
     * authorize book publishing.
     *
     * @return object|null Matching row containing disk_quota, or null.
     */
    public function bookPublishingUserType()
    {
        if ((string) $this->inst !== (string) session('lib_inst') || empty($this->utype)) {
            return null;
        }

        return DB::table('code_c_utype')
            ->where('inst', $this->inst)
            ->where('c_lang', 10)
            ->where('w2_utype', $this->utype)
            ->where('create_yn', 'Y')
            ->orderBy('code')
            ->first(['disk_quota']);
    }

    public function canPublishBooks(): bool
    {
        if ($this->isAdmin()) {
            return true;
        }
        // A user-type permission from institution A must not authorize
        // a user to publish into institution B by changing lib_inst.
        return (string) $this->inst === (string) session('lib_inst')
            && $this->bookPublishingUserType() !== null;
    }

    
    /**
     * Admins can manage any book in their institution.
     * Normal users require create_yn = 'Y'
     * and may manage only books they created.
     */
    public function canManageBook(\App\Models\Book $book): bool
    {
        // Check institution
        if ((string) $this->inst !== (string) session('lib_inst')
            || (string) $book->inst !== (string) $this->inst) {
            return false;
        }

        // Admins can manage all books
        if ($this->isAdmin()) {
            return true;
        }

        // Check code_c_utype.create_yn = 'Y'
        if (!$this->bookPublishingUserType()) {
            return false;
        }

        // Normal users can manage only their own books
        return $book->created_by !== null
            && (string) $book->created_by === (string) $this->id;
    }


    /** Return null for unlimited admin storage, bytes for eligible users. */
    public function bookDiskQuotaBytes(): ?int
    {
        if ($this->isAdmin()) {
            return null;
        }
        $type = $this->bookPublishingUserType();
        // Fail closed if the quota is missing or zero.
        return $type ? (int) floor(max(0, (float) $type->disk_quota) * 1048576) : 0;
    }

    public function favoriteBooks(){
        return $this->belongsToMany(Book::class, 'book_user_favorites')->withTimestamps();
    }
}