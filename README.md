# Comprehensive Guide: Fault-Tolerant Distributed Key-Value Store with Failure Detection

##  Project Overview
This project implements a decentralized, highly available, and fault-tolerant In-Memory Key-Value store utilizing **Laravel 11**. 

The system forms a **3-node cluster** (Node 8001, Node 8002, and Node 8003) designed to tackle core challenges in distributed systems, such as:
1. **Data Replication & Consistency**
2. **Conflict Resolution (Optimistic Concurrency Control via Versioning)**
3. **Failure Detection & Cluster Health Monitoring (Heartbeats)**

---

##  Key Features

### 1. Synchronous Data Replication
When a `SET` request is made to any live node, the node writes the data locally and immediately broadcasts it to all other active nodes in the cluster using Laravel's synchronous HTTP Client.

### 2. Conflict Resolution (Versioning)
To prevent data overriding and race conditions (e.g., if a network partition occurs), every key is attached to an incremental **Version Counter**. Nodes check incoming versions before updating their cache, strictly enforcing an **Optimistic Concurrency Control** model.

### 3. Failure Detection (Heartbeats)
Using a custom Artisan command (`php artisan cluster:health`), the system actively polls all cluster endpoints. If a node fails to respond within a specific timeout, it is automatically flagged as `DEAD` in the cluster topology state, allowing the system to safely navigate around failures.

---

##  Cluster Architecture
Each node operates on the same codebase but listens on a distinct network port to mimic a production cloud infrastructure environment:

* **Node 1:** `http://127.0.0.1:8001`
* **Node 2:** `http://127.0.0.1:8002`
* **Node 3:** `http://127.0.0.1:8003`

---

##  Step-by-Step Code Implementation

### Step 1: Initializing the Project & Enabling APIs
First, the Laravel project was created and initialized. To enable API routing in Laravel 11, the following command was executed to generate the `routes/api.php` file:
```bash
php artisan install:api