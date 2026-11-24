<?php

namespace App\Http\Requests;

/**
 * Patients report (RF22) of a month (one row per day) or of a year (one row per month).
 * It has the same parameters and limits as the income report: nobody registers in the
 * future, so it goes up to today. Every role sees it: they are totals, without personal data.
 */
class PatientsReportRequest extends PaymentsReportRequest {}
