# Lakbay Sining
A web-based cultural preservation platform developed as a capstone project for uplifting and highlighting the artworks in San Juan, Batangas.

## Overview

**Lakbay Sining** is a web-based application designed to preserve, promote, and digitize the cultural artworks of San Juan, Batangas. It provides a centralized platform for artist profile management, artwork documentation, Certificate of Authenticity (COA) processing, community engagement, and administrative oversight.

The system aims to digitally preserve local cultural artworks, provide a streamlined authentication and verification workflow for artists, and connect the community with the rich artistic heritage of San Juan, Batangas.

## Key Features

* Artist registration, verification, and profile management with portfolio showcase
* Artwork upload with category classification and cultural metadata
* Certificate of Authenticity (COA) file submission and management
* Admin COA review workflow — Accept, Reject, or Request Revision with notes
* Real-time notification system with smart routing to relevant artwork pages
* Artwork authentication status tracking and admin verification records
* Super Admin dashboard with analytics, audit logs, and report generation
* Event calendar with registration management and event teasers
* Community member portal with digital archive and favorites
* Public gallery for artwork discovery and visitor engagement
* Gallery music player and visitor experience tracking
* Role-based access control (Super Admin, Artist, Community Member, Visitor)
* Artist badge and verification system

## System Modules

### Super Admin Portal
Allows authorized Super Administrators to manage artworks, artists, events, and system settings. Includes artwork authentication record management, COA review and decision workflow, user management, audit logs, website analytics, and report generation.

### Artist Portal
Allows verified artists to manage their profile, upload artworks, submit Certificates of Authenticity, view COA review status and admin feedback, and receive real-time notifications on their artwork's progress through the system.

### Public Gallery Module
Displays the curated collection of cultural artworks to the general public, including artwork details, artist profiles, events, and cultural archive content — all without requiring an account.

### Community Member Portal
Allows registered community members to engage with the platform by browsing the digital archive, saving favorites, leaving comments, and participating in cultural events.

## Technology Stack

* **Backend:** PHP 8.x (Object-Oriented + Procedural)
* **Frontend:** HTML5, CSS3, Vanilla JavaScript
* **Database:** MySQL / MariaDB
* **Server:** Apache (XAMPP for local development; Hostinger for production)
* **Email Service:** PHPMailer
* **Version Control:** Git / GitHub

## Getting Started

### 1. Clone the Repository
Clone this repository to your local development environment.

### 2. Set Up Local Server
Install XAMPP (or any Apache + PHP + MySQL stack) and place the project folder inside the `htdocs` directory.

### 3. Configure the Database
Import the SQL schema from `database/cultural_platform.sql` into your MySQL server to create all required tables and initial data.

### 4. Configure the Application
Create `config/database.php` with your local database credentials following the structure used in the codebase.

### 5. Run the Application
Start Apache and MySQL through the XAMPP Control Panel, then access the system through your browser at `http://localhost/lakbay-sining`.

## Source Code Repository

The complete source code of **Lakbay Sining** is available through the project's GitHub repository.

**GitHub Repository:**
`https://github.com/h5nnii/lakbay-sining`

## Capstone Project

This system was developed as part of a capstone project in **Bachelor of Science in Information Systems**.

**Project:** Lakbay Sining: A Web-Based Cultural Preservation Platform for Uplifting and Highlighting the Artworks in San Juan, Batangas  
**Institution:** [Institution Name]  
**Developers:** [Developer Names]

The repository contains the complete source code and supporting documentation required for the development, deployment, and maintenance of the system.
