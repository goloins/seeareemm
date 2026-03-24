<?php



//seeareemm - a simple crm for keeping up with clients and running time totals

//db connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "seeareemm";

$sql = new mysqli($servername, $username, $password, $dbname);

if ($sql->connect_error) {
    die("Connection failed: " . $sql->connect_error);
}


$statuses = array(
    'active' => 'Active',
    'inactive' => 'Inactive',
    'payment_pending' => 'Payment Pending',
    'completed' => 'Completed'
);

//sql structures for clients, jobs, and joblets
//for clients table: id, name, phone, email, notes
//for jobs table: id, name, client_id, date_started, total_time_spent, notes, status
//for joblets table: id, name, job_id, contact, date_of_joblet, time_spent, notes, rate



class Client {
    public $name;
    public $jobs = array();
    public $phone;
    public $email;
    public $notes;
    public function __construct($id) {
        global $sql;
        //get client info from database and set properties
        $stmt = $sql->prepare("SELECT * FROM clients WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $this->id = $row['id'];
            $this->name = $row['name'];
            $this->phone = $row['phone'];
            $this->email = $row['email'];
            $this->notes = $row['notes'];
            $this->jobs[] = new Job($row['id']);
        }
    }
    public function getAllUnpaidJobs() {
        global $sql;
        $stmt = $sql->prepare("SELECT id FROM jobs WHERE client_id = ? AND status = 'payment_pending'");
        $stmt->bind_param("i", $this->id);
        $stmt->execute();
        $result = $stmt->get_result();
        $unpaid_jobs = array();
        while ($row = $result->fetch_assoc()) {
            $unpaid_jobs[] = new Job($row['id']);
        }
        return $unpaid_jobs;

    }

    public function getAllJobs() {
        global $sql;
        $stmt = $sql->prepare("SELECT id FROM jobs WHERE client_id = ?");
        $stmt->bind_param("i", $this->id);
        $stmt->execute();
        $result = $stmt->get_result();
        $jobs = array();
        while ($row = $result->fetch_assoc()) {
            $jobs[] = new Job($row['id']);
        }
        return $jobs;

    }

    public function getTotalPaymentAmount() {
        global $sql;
        $stmt = $sql->prepare("SELECT SUM(time_spent * rate) as total_payment FROM joblets WHERE job_id IN (SELECT id FROM jobs WHERE client_id = ?)");
        $stmt->bind_param("i", $this->id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            return $row['total_payment'];
        }
        return 0;
    }

    public function getAllIncompleteJobs() {
        global $sql;
        $stmt = $sql->prepare("SELECT id FROM jobs WHERE client_id = ? AND status != 'completed'");
        $stmt->bind_param("i", $this->id);
        $stmt->execute();
        $result = $stmt->get_result();
        $incomplete_jobs = array();
        while ($row = $result->fetch_assoc()) {
            $incomplete_jobs[] = new Job($row['id']);
        }
        return $incomplete_jobs;

    }

    public function getAllCompletedJobs() {
        global $sql;
        $stmt = $sql->prepare("SELECT id FROM jobs WHERE client_id = ? AND status = 'completed'");
        $stmt->bind_param("i", $this->id);
        $stmt->execute();
        $result = $stmt->get_result();
        $completed_jobs = array();
        while ($row = $result->fetch_assoc()) {
            $completed_jobs[] = new Job($row['id']);
        }
        return $completed_jobs;

    }

    public function getIncompleteJobTimeSpent() {
        global $sql;
        $stmt = $sql->prepare("SELECT SUM(time_spent) as total_time FROM joblets WHERE job_id IN (SELECT id FROM jobs WHERE client_id = ? AND status != 'completed')");
        $stmt->bind_param("i", $this->id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            return $row['total_time'];
        }
        return 0;
    }

    public function getAllIncompleteJobsandJoblets() {
        global $sql;
        $stmt = $sql->prepare("SELECT id FROM jobs WHERE client_id = ? AND status != 'completed'");
        $stmt->bind_param("i", $this->id);
        $stmt->execute();
        $result = $stmt->get_result();
        $incomplete_jobs_and_joblets = array();
        while ($row = $result->fetch_assoc()) {
            $job = new Job($row['id']);
            $incomplete_jobs_and_joblets[] = array(
                'job' => $job,
                'joblets' => $job->getIncompleteJoblets()
            );
        }
        return $incomplete_jobs_and_joblets;

    }
}

class Job {
    public $name;
    public $client_id;
    public $date_started;
    public $joblets = array();
    public $total_time_spent;
    public $notes;
    public $status;
    public function __construct($id) {
        global $sql;
        $stmt = $sql->prepare("SELECT * FROM jobs WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $this->id = $row['id'];
            $this->name = $row['name'];
            $this->client_id = $row['client_id'];
            $this->date_started = $row['date_started'];
            $this->total_time_spent = $row['total_time_spent'];
            $this->notes = $row['notes'];
            $this->status = $row['status'];
            $this->joblets[] = new Joblet($row['id']);
        }

    }
    public function getIncompleteJoblets() {
        global $sql;
        $stmt = $sql->prepare("SELECT id FROM joblets WHERE job_id = ? AND time_spent = 0");
        $stmt->bind_param("i", $this->id);
        $stmt->execute();
        $result = $stmt->get_result();
        $incomplete_joblets = array();
        while ($row = $result->fetch_assoc()) {
            $incomplete_joblets[] = new Joblet($row['id']);
        }
        return $incomplete_joblets;

    }

    public function getCompletedJoblets() {
        global $sql;
        $stmt = $sql->prepare("SELECT id FROM joblets WHERE job_id = ? AND time_spent > 0");
        $stmt->bind_param("i", $this->id);
        $stmt->execute();
        $result = $stmt->get_result();
        $completed_joblets = array();
        while ($row = $result->fetch_assoc()) {
            $completed_joblets[] = new Joblet($row['id']);
        }
        return $completed_joblets;

    }

    public function getTotalTimeSpent() {
        global $sql;
        $stmt = $sql->prepare("SELECT SUM(time_spent) as total_time FROM joblets WHERE job_id = ?");
        $stmt->bind_param("i", $this->id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            return $row['total_time'];
        }
        return 0;
    }

    public function getTotalPaymentAmount() {
        global $sql;
        $stmt = $sql->prepare("SELECT SUM(time_spent * rate) as total_payment FROM joblets WHERE job_id = ?");
        $stmt->bind_param("i", $this->id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            return $row['total_payment'];
        }
        return 0;
    }
}

class Joblet {
    public $name;
    public $job_id;
    public $contact;
    public $date_of_joblet;
    public $time_spent;
    public $notes;
    public $rate;
    public function __construct($id) {
        global $sql;
        $stmt = $sql->prepare("SELECT * FROM joblets WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $this->id = $row['id'];
            $this->name = $row['name'];
            $this->job_id = $row['job_id'];
            $this->contact = $row['contact'];
            $this->date_of_joblet = $row['date_of_joblet'];
            $this->time_spent = $row['time_spent'];
            $this->notes = $row['notes'];
            $this->rate = $row['rate'];
        }
    }
    public function getPaymentAmount() {
        return $this->time_spent * $this->rate;
    }
}