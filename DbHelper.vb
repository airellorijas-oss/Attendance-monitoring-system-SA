Imports System.Data
Imports System.Security.Cryptography
Imports System.Text
Imports MySql.Data.MySqlClient

''' <summary>
''' Centralized Database Helper for CPSC Computer Lab Attendance System
''' Handles connection management, parameterized queries, and secure password hashing.
''' </summary>
Public Class DbHelper
    ' Centralized Connection String - change here once to affect the entire application
    Private Shared ReadOnly ConnectionString As String = "Server=localhost;Port=3306;Database=sa_attendance_db;Uid=root;Pwd=;Charset=utf8mb4;Pooling=true;Min Pool Size=1;Max Pool Size=20;"

    ''' <summary>
    ''' Returns an open MySqlConnection using connection pooling
    ''' </summary>
    Public Shared Function GetConnection() As MySqlConnection
        Dim conn As New MySqlConnection(ConnectionString)
        conn.Open()
        Return conn
    End Function

    ''' <summary>
    ''' Executes a SELECT query with parameters and returns a DataTable
    ''' </summary>
    Public Shared Function ExecuteDataTable(query As String, Optional parameters As Dictionary(Of String, Object) = Nothing) As DataTable
        Dim dt As New DataTable()
        Using conn = GetConnection()
            Using cmd As New MySqlCommand(query, conn)
                If parameters IsNot Nothing Then
                    For Each p In parameters
                        cmd.Parameters.AddWithValue(p.Key, If(p.Value, DBNull.Value))
                    Next
                End If
                Using da As New MySqlDataAdapter(cmd)
                    da.Fill(dt)
                End Using
            End Using
        End Using
        Return dt
    End Function

    ''' <summary>
    ''' Executes an INSERT, UPDATE, or DELETE query with parameters
    ''' </summary>
    Public Shared Function ExecuteNonQuery(query As String, Optional parameters As Dictionary(Of String, Object) = Nothing) As Integer
        Using conn = GetConnection()
            Using cmd As New MySqlCommand(query, conn)
                If parameters IsNot Nothing Then
                    For Each p In parameters
                        cmd.Parameters.AddWithValue(p.Key, If(p.Value, DBNull.Value))
                    Next
                End If
                Return cmd.ExecuteNonQuery()
            End Using
        End Using
    End Function

    ''' <summary>
    ''' Executes a scalar query (e.g. COUNT, single value lookup)
    ''' </summary>
    Public Shared Function ExecuteScalar(query As String, Optional parameters As Dictionary(Of String, Object) = Nothing) As Object
        Using conn = GetConnection()
            Using cmd As New MySqlCommand(query, conn)
                If parameters IsNot Nothing Then
                    For Each p In parameters
                        cmd.Parameters.AddWithValue(p.Key, If(p.Value, DBNull.Value))
                    Next
                End If
                Return cmd.ExecuteScalar()
            End Using
        End Using
    End Function

    ''' <summary>
    ''' Computes SHA-256 hash for secure password storage
    ''' </summary>
    Public Shared Function HashPassword(password As String) As String
        Using sha256 As SHA256 = SHA256.Create()
            Dim bytes = Encoding.UTF8.GetBytes(password)
            Dim hash = sha256.ComputeHash(bytes)
            Dim sb As New StringBuilder()
            For Each b In hash
                sb.Append(b.ToString("x2"))
            Next
            Return sb.ToString()
        End Using
    End Function
End Class
