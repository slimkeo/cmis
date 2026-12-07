<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Member_model extends CI_Model {

    public function __construct()
    {
        parent::__construct();
    }

    public function count_all_members()
    {
        return (int)$this->db->count_all('members');
        
    }


    public function get_members_batch($offset = 0, $limit = 200)
    {
        $this->db->select('id, idnumber, passbook_no, employeeno, tscno, surname, name, cellnumber, dob, gender, schoolcode');
        // $this->db->where('cellnumber', '26876404197');
        $this->db->from('members');
        $this->db->limit($limit, $offset);
        $query = $this->db->get();
        return $query->result_array();
    }

    public function check_sms_sent($memberid,$smsid)
    {
        $this->db->where('memberid', $memberid);
        $this->db->where('smsid', $smsid);
        $this->db->from('sms_tracking');
        $query = $this->db->get();
        return $query->num_rows() > 0;
    }

    public function track_sms($memberid, $smsid)
    {
        $this->db->insert('sms_tracking', [
            'memberid'   => (int) $memberid,
            'smsid'      => (int) $smsid,
            'createdate' => date('Y-m-d H:i:s'),
        ]);
        return $this->db->insert_id();
    }

    public function count_sms_recipients($smsid)
    {
        $this->db->where('smsid', (int) $smsid);
        return (int) $this->db->count_all_results('sms_tracking');
    }

}
