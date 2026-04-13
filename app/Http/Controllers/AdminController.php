<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use App\Models\User;
use App\Models\Shop;
use App\Interfaces\AdminRepositoryInterface;
use App\Mail\MondayTicketMail;
use App\Utils\Constants;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    private AdminRepositoryInterface $adminRepository;

    public function __construct(AdminRepositoryInterface $adminRepository ){
        $this->adminRepository = $adminRepository;
    }

    public function indexAction(){
        $admin = $this->adminRepository->index();
        $shops = Shop::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('admin.auth-users.index',compact('admin', 'shops'));
    }
    public function storeAction(Request $request){
        $request->validate([
            'email' => 'required|email|unique:users,email',
            'name' => 'required|string|max:255',
            'role' => 'required|in:' . Constants::USER_TYPE_SHOP_ADMIN . ',' . Constants::USER_TYPE_SUPER_ADMIN,
            'shop_id' => [
                Rule::requiredIf(fn () => $request->input('role') === Constants::USER_TYPE_SHOP_ADMIN),
                'nullable',
                'integer',
                'exists:shops,id',
            ],
            'password' => 'required|string|min:8|max:20',
            'confirm_password' => 'required|same:password',
        ]);
        $data = $request->except(['_token', 'confirm_password']);
        if (($data['role'] ?? null) !== Constants::USER_TYPE_SHOP_ADMIN) {
            $data['shop_id'] = null;
        }
        $data['password'] = Hash::make($data['password']);
        $admin =  $this->adminRepository->store($data);
       if(!empty($admin)){
            return response()->json(['status'=>'true','msg'=>'User added successfully']);
            }
            else{
            return response()->json(['status'=>'false','msg'=>'User added unsuccessfully,Please try again']);
            }
        }

    public function updateAction(Request $request){
        $request->validate([
            'userId' => 'required|integer|exists:users,id',
            'isChecked' => 'required',
        ]);

        $status = $request->isChecked == 'true' ? 1 : 0;
        $user = User::query()->find($request->userId);

        if (! $user) {
            return response()->json(['status' =>'false', 'message' =>'User not found.'], 404);
        }

        $user->is_active = $status;
        $user->save();

        return response()->json(['status' =>'true', 'message' =>'Active/Inactive status updated successfully']);
    }


    public function deleteAction($id){
        try {
            $this->adminRepository->destroy($id);
            return redirect()->back()->with('success','User deleted successfully');
        } catch (Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function feedbackStoreAction(Request $request)
    {
        $request->validate([
            'email'   => 'email|nullable',
            'subject' => 'required',
            'message' => 'required',
        ], [
            'email.email' => 'Het veld e-mailadres moet een geldig e-mailadres zijn.',
            'subject.required' => 'Het veld onderwerp is verplicht.',
            'message.required' => 'Het veld bericht is verplicht.',
        ]);

        $toaddress = config('services.monday_board_mail.to_address');
        $cc_emails = config('services.monday_board_mail.cc_address');

        $mail_request['name']    = $request->name ?? '';
        $mail_request['type']    = $request->type ??'BACKEND-APP';
        $mail_request['email']   = $request->email ?? '';
        $mail_request['url']     = $request->url;
        $mail_request['subject'] =  $mail_request['type'].':' . $request->subject; // Add type to subject
        $mail_request['date'] = Carbon::now()->format('Y-m-d H:i:s');
        $mail_request['message'] = $request->message;
        Log::info('Feedback Request to address : ' . $toaddress);
        // Log::info('CC Emails: ' , $cc_emails);
        $isSent = Mail::to($toaddress)->cc($cc_emails)->send(new MondayTicketMail($mail_request));

        // Log::info(json_encode($isSent));
        if ($isSent instanceof \Illuminate\Mail\SentMessage) {
            $response['message'] = 'Your feedback has been sent';
            return response()->json($response);
        }else{
            $response['message'] = 'Sorry, somthing went wrong';
            return response()->json($response);
        }
    }


}
