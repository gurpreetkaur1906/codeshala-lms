<?php
// LearnSphere LMS configuration. Change these for your environment.
const DB_HOST = '127.0.0.1';
const DB_NAME = 'learnsphere_lms';
const DB_USER = 'root';
const DB_PASS = '';

const APP_NAME = 'CodeShala';
const BASE_URL = '/lms';              // URL path where the app is served
const DEFAULT_PASS_PERCENT = 60.00;   // certificate when score >= this
const LESSON_COMPLETE_TOLERANCE = 0.98; // fraction of unique coverage that counts a lesson complete
const MAX_PLAYBACK_RATE = 2.0;        // credited seconds per wall-clock second (anti-skip bound)
const EXAM_GRACE_SECONDS = 5;         // network grace after deadline for saving answers
const MAX_VIDEO_MB = 200;
