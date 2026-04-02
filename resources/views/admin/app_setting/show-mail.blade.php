@extends('admin.layout.app')
@section('body')
    <div class="row">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Mail Send</h3>
                    <div class="card-tools">
                       
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                    <table id="winnersTable" class="table table-striped table table-bordered sortable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Recipient ID</th>
                                <th>Email</th>
                                <th>Mail Type</th>
                                <th>Send At</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($mail_send_data as $value)
                            <tr>
                                <td>{{$loop->iteration}}</td>
                                <td>{{$value->mail_recipient_id}}</td>
                                <td>{{$value->email}}</td>
                                <td>{{$value->mail_type}}</td>
                                <td>{{date('Y-m-d H:i:s',strtotime($value->created_at))}}</td>
                              
                            </tr> 
                            @endforeach
                            @if(count($mail_send_data) <= 0)
                                 <td colspan="6" class="text-center">No Data Found</td>
                            @endif
                        </tbody>
                    </table>
                    </div>
                </div>
                <!-- /.card-body -->
            </div>
        </div>
     </div>
    @endsection
